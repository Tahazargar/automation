<?php

declare(strict_types=1);

use App\Modules\Crawler\Contracts\FetcherFactoryInterface;
use App\Modules\Crawler\Contracts\RequestThrottleInterface;
use App\Modules\Crawler\Contracts\Sleeper;
use App\Modules\Crawler\Data\CrawlItemData;
use App\Modules\Crawler\Data\CrawlServiceConfig;
use App\Modules\Crawler\Data\FetchResponse;
use App\Modules\Crawler\Enums\CrawlRunStatus;
use App\Modules\Crawler\Enums\CrawlTrigger;
use App\Modules\Crawler\Models\CrawlItem;
use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\LinkedInJobs\Services\LinkedInJobsService;
use App\Modules\Services\Registry\CrawlServiceRegistry;
use Tests\Support\Crawler\FakeFetcher;
use Tests\Support\Crawler\FakeFetcherFactory;
use Tests\Support\Crawler\FakeSleeper;
use Tests\Support\Crawler\FakeThrottle;

function makeLinkedInRun(): CrawlRun
{
    return CrawlRun::query()->create([
        'service_key' => 'linkedin-jobs',
        'service_name' => 'LinkedIn Public Jobs',
        'trigger' => CrawlTrigger::Manual,
        'driver' => 'http',
        'status' => CrawlRunStatus::Pending,
        'settings' => [],
    ]);
}

it('is registered in the crawl service registry', function (): void {
    expect(app(CrawlServiceRegistry::class)->has('linkedin-jobs'))->toBeTrue()
        ->and(app(CrawlServiceRegistry::class)->get('linkedin-jobs'))->toBeInstanceOf(LinkedInJobsService::class);
});

it('builds search targets from keywords, location and pages', function (): void {
    $requests = app(LinkedInJobsService::class)->targets(new CrawlServiceConfig('linkedin-jobs', 'http', [
        'keywords' => ['php developer', 'laravel'],
        'location' => 'Tehran',
        'pages' => 2,
    ]));

    expect($requests)->toHaveCount(4)
        ->and($requests[0]->url)->toContain('keywords=php+developer')
        ->and($requests[0]->url)->toContain('location=Tehran')
        ->and($requests[1]->url)->toContain('start=25')
        ->and($requests[0]->headers['User-Agent'])->not->toBe('');
});

it('uses explicit urls when provided', function (): void {
    $requests = app(LinkedInJobsService::class)->targets(new CrawlServiceConfig('linkedin-jobs', 'http', [
        'urls' => [
            'https://www.linkedin.com/jobs/view/1/',
            'https://www.linkedin.com/jobs/view/2/',
        ],
    ]));

    expect($requests)->toHaveCount(2)
        ->and($requests[0]->url)->toBe('https://www.linkedin.com/jobs/view/1/');
});

it('persists parsed items through the repository', function (): void {
    $run = makeLinkedInRun();

    $result = app(LinkedInJobsService::class)->persist([
        new CrawlItemData('3812345678', ['title' => 'Senior PHP Developer'], 'https://www.linkedin.com/jobs/view/3812345678/'),
    ], $run);

    expect($result->newCount)->toBe(1)
        ->and(CrawlItem::query()->where('service_key', 'linkedin-jobs')->count())->toBe(1);
});

it('adds remote and easy-apply filters to the search url', function (): void {
    $requests = app(LinkedInJobsService::class)->targets(new CrawlServiceConfig('linkedin-jobs', 'http', [
        'keywords' => ['laravel'],
        'workplace' => 'remote',
        'easy_apply_only' => true,
    ]));

    expect($requests)->toHaveCount(1)
        ->and($requests[0]->url)->toContain('f_WT=2')
        ->and($requests[0]->url)->toContain('f_AL=true');
});

it('maps hybrid and on-site workplace settings to linkedin codes', function (): void {
    $requests = app(LinkedInJobsService::class)->targets(new CrawlServiceConfig('linkedin-jobs', 'http', [
        'keywords' => ['php'],
        'workplace' => ['remote', 'hybrid'],
    ]));

    expect($requests[0]->url)->toContain('f_WT=2%2C3');
});

it('exposes a conservative default schedule', function (): void {
    expect(app(LinkedInJobsService::class)->defaultSchedule())->toBe('0 */12 * * *');
});

it('fetches job details for items seen in the run', function (): void {
    $run = makeLinkedInRun();

    $item = CrawlItem::query()->create([
        'service_key' => 'linkedin-jobs',
        'unique_key' => '3812345678',
        'payload' => ['title' => 'Senior PHP Developer'],
        'source_url' => 'https://www.linkedin.com/jobs/view/3812345678/',
        'first_seen_at' => now(),
        'last_seen_at' => now(),
        'last_run_id' => $run->id,
    ]);

    $detailHtml = <<<'HTML'
    <html><head><script type="application/ld+json">{"@type":"JobPosting","description":"<p>Build things.</p>","jobLocationType":"TELECOMMUTE","directApply":true,"hiringOrganization":{"name":"Acme Corp"}}</script></head><body></body></html>
    HTML;

    $fetcher = new FakeFetcher([
        new FetchResponse('https://www.linkedin.com/jobs-guest/jobs/api/jobPosting/3812345678', 200, $detailHtml),
    ]);

    app()->instance(FetcherFactoryInterface::class, new FakeFetcherFactory($fetcher));
    app()->instance(RequestThrottleInterface::class, new FakeThrottle);
    app()->instance(Sleeper::class, new FakeSleeper);

    app(LinkedInJobsService::class)->afterRun($run);

    $item->refresh();

    expect($fetcher->requests)->toHaveCount(1)
        ->and($fetcher->requests[0]->url)->toBe('https://www.linkedin.com/jobs-guest/jobs/api/jobPosting/3812345678')
        ->and($item->payload['description'])->toBe('Build things.')
        ->and($item->payload['remote'])->toBeTrue()
        ->and($item->payload['easy_apply'])->toBeTrue()
        ->and($item->payload['detail_fetched_at'])->not->toBeNull();
});

it('stops detail fetching when linkedin rate limits the request', function (): void {
    $run = makeLinkedInRun();

    foreach (['3812345678', '3899999999'] as $jobId) {
        CrawlItem::query()->create([
            'service_key' => 'linkedin-jobs',
            'unique_key' => $jobId,
            'payload' => ['title' => 'Job '.$jobId],
            'source_url' => 'https://www.linkedin.com/jobs/view/'.$jobId.'/',
            'first_seen_at' => now(),
            'last_seen_at' => now(),
            'last_run_id' => $run->id,
        ]);
    }

    $fetcher = new FakeFetcher([
        new FetchResponse('https://www.linkedin.com/jobs-guest/jobs/api/jobPosting/3812345678', 429, ''),
    ]);

    app()->instance(FetcherFactoryInterface::class, new FakeFetcherFactory($fetcher));
    app()->instance(RequestThrottleInterface::class, new FakeThrottle);
    app()->instance(Sleeper::class, new FakeSleeper);

    app(LinkedInJobsService::class)->afterRun($run);

    expect($fetcher->requests)->toHaveCount(1);
});

it('skips detail fetching when disabled in the run settings', function (): void {
    $run = makeLinkedInRun();
    $run->update(['settings' => ['fetch_details' => false]]);

    CrawlItem::query()->create([
        'service_key' => 'linkedin-jobs',
        'unique_key' => '3812345678',
        'payload' => ['title' => 'Senior PHP Developer'],
        'source_url' => 'https://www.linkedin.com/jobs/view/3812345678/',
        'first_seen_at' => now(),
        'last_seen_at' => now(),
        'last_run_id' => $run->id,
    ]);

    $fetcher = new FakeFetcher;

    app()->instance(FetcherFactoryInterface::class, new FakeFetcherFactory($fetcher));
    app()->instance(RequestThrottleInterface::class, new FakeThrottle);
    app()->instance(Sleeper::class, new FakeSleeper);

    app(LinkedInJobsService::class)->afterRun($run);

    expect($fetcher->requests)->toBeEmpty();
});
