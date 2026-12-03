<?php

declare(strict_types=1);

use App\Modules\Crawler\Enums\CrawlRunStatus;
use App\Modules\Crawler\Enums\CrawlTrigger;
use App\Modules\Crawler\Jobs\RunCrawlServiceJob;
use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\Services\Actions\StartCrawlRunAction;
use App\Modules\Services\Models\CrawlService;
use App\Modules\Services\Registry\CrawlServiceRegistry;
use App\Support\Exceptions\ApiException;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Crawler\DummyCrawlService;

it('creates a pending run and dispatches the job', function (): void {
    Queue::fake();
    $service = CrawlService::query()->create(['key' => 'dummy', 'name' => 'Dummy', 'driver' => 'http']);
    app(CrawlServiceRegistry::class)->register(new DummyCrawlService('dummy'));

    $run = app(StartCrawlRunAction::class)->execute($service, CrawlTrigger::Manual);

    expect($run->status)->toBe(CrawlRunStatus::Pending)
        ->and($run->service_key)->toBe('dummy')
        ->and($run->trigger)->toBe(CrawlTrigger::Manual);

    Queue::assertPushed(
        RunCrawlServiceJob::class,
        fn (RunCrawlServiceJob $job): bool => $job->runId === $run->id,
    );
});

it('rejects a second run while one is active', function (): void {
    Queue::fake();
    $service = CrawlService::query()->create(['key' => 'dummy', 'name' => 'Dummy', 'driver' => 'http']);
    app(CrawlServiceRegistry::class)->register(new DummyCrawlService('dummy'));

    CrawlRun::query()->create([
        'service_key' => 'dummy',
        'service_name' => 'Dummy',
        'trigger' => CrawlTrigger::Manual,
        'driver' => 'http',
        'status' => CrawlRunStatus::Running,
    ]);

    expect(fn () => app(StartCrawlRunAction::class)->execute($service, CrawlTrigger::Manual))
        ->toThrow(ApiException::class);

    Queue::assertNothingPushed();
});

it('rejects a service that is not registered', function (): void {
    Queue::fake();
    $service = CrawlService::query()->create(['key' => 'ghost', 'name' => 'Ghost', 'driver' => 'http']);

    expect(fn () => app(StartCrawlRunAction::class)->execute($service, CrawlTrigger::Manual))
        ->toThrow(ApiException::class);

    expect(CrawlRun::query()->count())->toBe(0);
});
