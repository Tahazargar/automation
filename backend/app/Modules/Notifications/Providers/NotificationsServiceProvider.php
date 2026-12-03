<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Providers;

use App\Modules\Crawler\Events\CrawlRunFinished;
use App\Modules\Notifications\Listeners\SendCrawlRunNotificationListener;
use App\Modules\Notifications\Services\CrawlRunNotifier;
use App\Modules\Notifications\Services\TelegramClient;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Event;

final class NotificationsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TelegramClient::class);
        $this->app->singleton(CrawlRunNotifier::class);
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(CrawlRunFinished::class, SendCrawlRunNotificationListener::class);
    }

    protected function moduleName(): string
    {
        return 'Notifications';
    }
}
