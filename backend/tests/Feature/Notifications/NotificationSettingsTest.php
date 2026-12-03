<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Notifications\Enums\NotificationChannel;
use App\Modules\Notifications\Models\UserNotificationSetting;
use Illuminate\Support\Facades\Http;

it('requires authentication for notification settings', function (): void {
    $this->getJson('/api/v1/notification-settings')->assertUnauthorized();
});

it('returns default settings for every channel', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/v1/notification-settings')
        ->assertOk()
        ->assertJsonPath('data.0.channel', 'telegram')
        ->assertJsonPath('data.0.enabled', false)
        ->assertJsonPath('data.1.channel', 'email')
        ->assertJsonPath('data.1.enabled', false);
});

it('updates notification settings', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->putJson('/api/v1/notification-settings', [
        'settings' => [
            ['channel' => 'telegram', 'enabled' => true, 'telegram_chat_id' => '42'],
            ['channel' => 'email', 'enabled' => true],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.0.enabled', true)
        ->assertJsonPath('data.0.telegram_chat_id', '42');

    $telegram = UserNotificationSetting::query()
        ->where('user_id', $user->id)
        ->where('channel', NotificationChannel::Telegram)
        ->firstOrFail();

    expect($telegram->enabled)->toBeTrue()
        ->and($telegram->telegram_chat_id)->toBe('42');
});

it('validates the notification channel', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->putJson('/api/v1/notification-settings', [
        'settings' => [['channel' => 'sms', 'enabled' => true]],
    ])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR');
});

it('sends a test notification to enabled channels', function (): void {
    Http::fake();
    config(['services.telegram.bot_token' => 'test-token']);

    $user = User::factory()->create();
    UserNotificationSetting::query()->create([
        'user_id' => $user->id,
        'channel' => NotificationChannel::Telegram,
        'enabled' => true,
        'telegram_chat_id' => '99',
    ]);

    $this->actingAs($user)->postJson('/api/v1/notification-settings/test')
        ->assertOk()
        ->assertJsonPath('success', true);

    Http::assertSent(static fn ($request): bool => str_contains($request->url(), 'sendMessage'));
});

it('returns a conflict when testing with no enabled channel', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/api/v1/notification-settings/test')
        ->assertStatus(409)
        ->assertJsonPath('code', 'CONFLICT');
});

it('reports failure when no enabled channel can deliver', function (): void {
    config(['services.telegram.bot_token' => '']);

    $user = User::factory()->create();
    UserNotificationSetting::query()->create([
        'user_id' => $user->id,
        'channel' => NotificationChannel::Telegram,
        'enabled' => true,
        'telegram_chat_id' => '99',
    ]);

    $this->actingAs($user)->postJson('/api/v1/notification-settings/test')
        ->assertStatus(400)
        ->assertJsonPath('code', 'BAD_REQUEST');
});
