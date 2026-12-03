<?php

declare(strict_types=1);

namespace App\Modules\LinkedInJobs\Providers;

use App\Modules\LinkedInJobs\Services\LinkedInJobsService;
use App\Modules\Services\Registry\CrawlServiceRegistry;
use App\Support\Modules\ModuleServiceProvider;

final class LinkedInJobsServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        $this->app->make(CrawlServiceRegistry::class)->register(
            $this->app->make(LinkedInJobsService::class),
        );
    }

    protected function moduleName(): string
    {
        return 'LinkedInJobs';
    }
}
