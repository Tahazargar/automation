<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Crawler\Enums\CrawlRunStatus;
use App\Modules\Crawler\Enums\CrawlTrigger;
use App\Modules\Crawler\Events\CrawlRunFinished;
use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\Notifications\Enums\NotificationChannel;
use App\Modules\Notifications\Jobs\SendCrawlRunNotificationJob;
use App\Modules\Notifications\Mail\NotificationMail;
use App\Modules\Notifications\Models\UserNotificationSetting;
use App\Modules\Notifications\Services\CrawlRunNotifier;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

/**
 * @param  array<string, mixed>  $attributes
 */
function makeNotifRun(array $attributes = []): CrawlRun
{
    return CrawlRun::query()->create(array_merge([
        'service_key' => 'alpha',
        'service_name' => 'Alpha',
        'trigger' => CrawlTrigger::Manual,
        'driver' => 'http',
        'status' => CrawlRunStatus::Completed,
        'items_found' => 3,
        'items_new' => 2,
        'items_updated' => 1,
    ], $attributes));
}

it('dispatches a notification job when a run finishes with new items', function (): void {
    Queue::fake();
    $run = makeNotifRun();

    event(new CrawlRunFinished($run));

    Queue::assertPushed(SendCrawlRunNotificationJob::class);
});

it('does not dispatch when a run has no new items', function (): void {
    Queue::fake();
    $run = makeNotifRun(['items_new' => 0]);

    event(new CrawlRunFinished($run));

    Queue::assertNotPushed(SendCrawlRunNotificationJob::class);
});

it('notifies enabled telegram and email channels', function (): void {
    Http::fake();
    Mail::fake();
    config(['services.telegram.bot_token' => 'test-token']);

    $user = User::factory()->create();
    UserNotificationSetting::query()->create([
        'user_id' => $user->id,
        'channel' => NotificationChannel::Telegram,
        'enabled' => true,
        'telegram_chat_id' => '99',
    ]);
    UserNotificationSetting::query()->create([
        'user_id' => $user->id,
        'channel' => NotificationChannel::Email,
        'enabled' => true,
    ]);

    app(CrawlRunNotifier::class)->notify(makeNotifRun());

    Http::assertSent(static fn ($request): bool => str_contains($request->url(), 'sendMessage'));
    Mail::assertSent(NotificationMail::class, static fn (NotificationMail $mail): bool => $mail->hasTo($user->email));
});

it('skips disabled channels', function (): void {
    Http::fake();
    Mail::fake();

    $user = User::factory()->create();
    UserNotificationSetting::query()->create([
        'user_id' => $user->id,
        'channel' => NotificationChannel::Email,
        'enabled' => false,
    ]);

    app(CrawlRunNotifier::class)->notify(makeNotifRun());

    Http::assertNothingSent();
    Mail::assertNothingSent();
});
