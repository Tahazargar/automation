<?php

declare(strict_types=1);

use App\Modules\Crawler\Contracts\FetcherFactoryInterface;
use App\Modules\Crawler\Contracts\RequestThrottleInterface;
use App\Modules\Crawler\Contracts\Sleeper;
use App\Modules\Crawler\Data\FetchRequest;
use App\Modules\Crawler\Data\FetchResponse;
use App\Modules\Crawler\Enums\CrawlRunStatus;
use App\Modules\Crawler\Enums\CrawlTrigger;
use App\Modules\Crawler\Exceptions\FetchFailedException;
use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\Crawler\Repositories\CrawlItemRepository;
use App\Modules\Crawler\Services\CrawlRunner;
use App\Modules\Services\Registry\CrawlServiceRegistry;
use Tests\Support\Crawler\DummyCrawlService;
use Tests\Support\Crawler\FakeFetcher;
use Tests\Support\Crawler\FakeFetcherFactory;
use Tests\Support\Crawler\FakeSleeper;
use Tests\Support\Crawler\FakeThrottle;

function makeCrawlRun(string $serviceKey = 'dummy', string $driver = 'http'): CrawlRun
{
    return CrawlRun::query()->create([
        'service_key' => $serviceKey,
        'service_name' => 'Dummy Service',
        'trigger' => CrawlTrigger::Manual,
        'driver' => $driver,
        'status' => CrawlRunStatus::Pending,
        'settings' => [],
    ]);
}

function bindCrawlerFakes(FakeFetcher $fetcher, ?FakeThrottle $throttle = null): void
{
    app()->instance(FetcherFactoryInterface::class, new FakeFetcherFactory($fetcher));
    app()->instance(Sleeper::class, new FakeSleeper);
    app()->instance(RequestThrottleInterface::class, $throttle ?? new FakeThrottle);
}

it('runs a service end to end and records counters', function (): void {
    $service = new DummyCrawlService('dummy', targets: [
        new FetchRequest('https://a.example.com/1'),
        new FetchRequest('https://a.example.com/2'),
    ]);
    app(CrawlServiceRegistry::class)->register($service);

    $throttle = new FakeThrottle;
    bindCrawlerFakes(new FakeFetcher([
        new FetchResponse('https://a.example.com/1', 200, '<html></html>'),
        new FetchResponse('https://a.example.com/2', 200, '<html></html>'),
    ]), $throttle);

    $run = makeCrawlRun();
    app(CrawlRunner::class)->run($run);
    $run->refresh();

    expect($run->status)->toBe(CrawlRunStatus::Completed)
        ->and($run->targets_total)->toBe(2)
        ->and($run->targets_processed)->toBe(2)
        ->and($run->items_found)->toBe(2)
        ->and($run->items_new)->toBe(2)
        ->and($run->items_updated)->toBe(0)
        ->and($run->errors_count)->toBe(0)
        ->and($run->started_at)->not->toBeNull()
        ->and($run->finished_at)->not->toBeNull()
        ->and($run->duration_ms)->not->toBeNull()
        ->and($throttle->domains)->toBe(['a.example.com', 'a.example.com'])
        ->and($service->afterRunCalls)->toBe(1)
        ->and($run->logs()->count())->toBeGreaterThan(0);
});

it('aborts when the consecutive failure threshold is reached', function (): void {
    config(['crawler.failure_threshold.consecutive' => 2]);

    app(CrawlServiceRegistry::class)->register(new DummyCrawlService('dummy', targets: [
        new FetchRequest('https://a.example.com/1'),
        new FetchRequest('https://a.example.com/2'),
        new FetchRequest('https://a.example.com/3'),
    ]));
    bindCrawlerFakes(new FakeFetcher([
        new FetchFailedException('boom'),
        new FetchFailedException('boom'),
        new FetchFailedException('boom'),
    ]));

    $run = makeCrawlRun();
    app(CrawlRunner::class)->run($run);
    $run->refresh();

    expect($run->status)->toBe(CrawlRunStatus::Aborted)
        ->and($run->targets_processed)->toBe(2)
        ->and($run->errors_count)->toBe(2);
});

it('marks the run failed when every target fails below the abort threshold', function (): void {
    config(['crawler.failure_threshold.consecutive' => 5]);

    app(CrawlServiceRegistry::class)->register(new DummyCrawlService('dummy', targets: [
        new FetchRequest('https://a.example.com/1'),
    ]));
    bindCrawlerFakes(new FakeFetcher([new FetchFailedException('boom')]));

    $run = makeCrawlRun();
    app(CrawlRunner::class)->run($run);
    $run->refresh();

    expect($run->status)->toBe(CrawlRunStatus::Failed)
        ->and($run->targets_processed)->toBe(1)
        ->and($run->errors_count)->toBe(1);
});

it('fails the run when the service is not registered', function (): void {
    bindCrawlerFakes(new FakeFetcher);

    $run = makeCrawlRun('missing');
    app(CrawlRunner::class)->run($run);
    $run->refresh();

    expect($run->status)->toBe(CrawlRunStatus::Failed)
        ->and($run->error_message)->toContain('not registered');
});

it('counts updated items on a second run', function (): void {
    $repository = app(CrawlItemRepository::class);
    $service = new DummyCrawlService(
        'dummy',
        targets: [new FetchRequest('https://a.example.com/1')],
        persister: fn (array $items, CrawlRun $run) => $repository->upsertMany('dummy', $items, $run->id),
    );
    app(CrawlServiceRegistry::class)->register($service);
    bindCrawlerFakes(new FakeFetcher([
        new FetchResponse('https://a.example.com/1', 200, '<html></html>'),
        new FetchResponse('https://a.example.com/1', 200, '<html></html>'),
    ]));

    $first = makeCrawlRun();
    app(CrawlRunner::class)->run($first);
    $first->refresh();

    $second = makeCrawlRun();
    app(CrawlRunner::class)->run($second);
    $second->refresh();

    expect($first->items_new)->toBe(1)
        ->and($first->items_updated)->toBe(0)
        ->and($second->items_new)->toBe(0)
        ->and($second->items_updated)->toBe(1);
});
