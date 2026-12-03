<?php

declare(strict_types=1);

namespace App\Modules\Services\Providers;

use App\Modules\Crawler\Contracts\CrawlServiceResolverInterface;
use App\Modules\Services\Console\DispatchScheduledRunsCommand;
use App\Modules\Services\Console\SyncCrawlServicesCommand;
use App\Modules\Services\Registry\CrawlServiceRegistry;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Contracts\Foundation\Application;

final class ServicesServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CrawlServiceRegistry::class);
        $this->app->bind(
            CrawlServiceResolverInterface::class,
            fn (Application $app): CrawlServiceRegistry => $app->make(CrawlServiceRegistry::class),
        );
    }

    public function boot(): void
    {
        parent::boot();

        $this->commands([
            SyncCrawlServicesCommand::class,
            DispatchScheduledRunsCommand::class,
        ]);
    }

    protected function moduleName(): string
    {
        return 'Services';
    }
}
