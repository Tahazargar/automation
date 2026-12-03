<?php

declare(strict_types=1);

use App\Modules\Auth\Providers\AuthServiceProvider;
use App\Modules\Crawler\Providers\CrawlerServiceProvider;
use App\Modules\Exports\Providers\ExportsServiceProvider;
use App\Modules\LinkedInJobs\Providers\LinkedInJobsServiceProvider;
use App\Modules\Notifications\Providers\NotificationsServiceProvider;
use App\Modules\Services\Providers\ServicesServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;

return [
    AppServiceProvider::class,
    HorizonServiceProvider::class,
    AuthServiceProvider::class,
    CrawlerServiceProvider::class,
    ServicesServiceProvider::class,
    LinkedInJobsServiceProvider::class,
    NotificationsServiceProvider::class,
    ExportsServiceProvider::class,
];
