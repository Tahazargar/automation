<?php

declare(strict_types=1);

use App\Modules\Crawler\Enums\CrawlRunStatus;
use App\Modules\Crawler\Enums\CrawlTrigger;
use App\Modules\Crawler\Jobs\RunCrawlServiceJob;
use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\Services\Models\CrawlService;
use App\Modules\Services\Registry\CrawlServiceRegistry;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Crawler\DummyCrawlService;

it('dispatches runs for due enabled services', function (): void {
    Queue::fake();
    CrawlService::query()->create([
        'key' => 'alpha',
        'name' => 'Alpha',
        'driver' => 'http',
        'schedule' => '* * * * *',
        'enabled' => true,
    ]);
    app(CrawlServiceRegistry::class)->register(new DummyCrawlService('alpha', 'Alpha'));

    $this->artisan('crawl:dispatch-scheduled')->assertSuccessful();

    Queue::assertPushed(RunCrawlServiceJob::class);

    expect(CrawlRun::query()
        ->where('service_key', 'alpha')
        ->where('trigger', CrawlTrigger::Scheduled)
        ->exists())->toBeTrue();
});

it('skips disabled services', function (): void {
    Queue::fake();
    CrawlService::query()->create([
        'key' => 'alpha',
        'name' => 'Alpha',
        'driver' => 'http',
        'schedule' => '* * * * *',
        'enabled' => false,
    ]);
    app(CrawlServiceRegistry::class)->register(new DummyCrawlService('alpha', 'Alpha'));

    $this->artisan('crawl:dispatch-scheduled')->assertSuccessful();

    Queue::assertNothingPushed();
});

it('skips services with invalid cron expressions', function (): void {
    Queue::fake();
    CrawlService::query()->create([
        'key' => 'alpha',
        'name' => 'Alpha',
        'driver' => 'http',
        'schedule' => 'not-a-cron',
        'enabled' => true,
    ]);
    app(CrawlServiceRegistry::class)->register(new DummyCrawlService('alpha', 'Alpha'));

    $this->artisan('crawl:dispatch-scheduled')->assertSuccessful();

    Queue::assertNothingPushed();
});

it('skips services that already have an active run', function (): void {
    Queue::fake();
    CrawlService::query()->create([
        'key' => 'alpha',
        'name' => 'Alpha',
        'driver' => 'http',
        'schedule' => '* * * * *',
        'enabled' => true,
    ]);
    app(CrawlServiceRegistry::class)->register(new DummyCrawlService('alpha', 'Alpha'));
    CrawlRun::query()->create([
        'service_key' => 'alpha',
        'service_name' => 'Alpha',
        'trigger' => CrawlTrigger::Scheduled,
        'driver' => 'http',
        'status' => CrawlRunStatus::Running,
    ]);

    $this->artisan('crawl:dispatch-scheduled')->assertSuccessful();

    Queue::assertNothingPushed();
});
