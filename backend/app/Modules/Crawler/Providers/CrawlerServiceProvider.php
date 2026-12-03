<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Providers;

use App\Modules\Crawler\Contracts\FetcherFactoryInterface;
use App\Modules\Crawler\Contracts\ProxyProviderInterface;
use App\Modules\Crawler\Contracts\RequestThrottleInterface;
use App\Modules\Crawler\Contracts\Sleeper;
use App\Modules\Crawler\Fetchers\FetcherFactory;
use App\Modules\Crawler\Logging\CrawlRunLogger;
use App\Modules\Crawler\Politeness\DomainRateLimiter;
use App\Modules\Crawler\Politeness\SystemSleeper;
use App\Modules\Crawler\Proxies\NullProxyProvider;
use App\Modules\Crawler\Repositories\CrawlItemRepository;
use App\Support\Modules\ModuleServiceProvider;

final class CrawlerServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProxyProviderInterface::class, NullProxyProvider::class);
        $this->app->bind(Sleeper::class, SystemSleeper::class);
        $this->app->bind(RequestThrottleInterface::class, DomainRateLimiter::class);
        $this->app->singleton(FetcherFactoryInterface::class, FetcherFactory::class);
        $this->app->singleton(CrawlItemRepository::class);
        $this->app->singleton(CrawlRunLogger::class);
    }

    protected function moduleName(): string
    {
        return 'Crawler';
    }
}
