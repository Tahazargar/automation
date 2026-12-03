<?php

declare(strict_types=1);

use App\Modules\Services\Models\CrawlService;
use App\Modules\Services\Registry\CrawlServiceRegistry;
use Tests\Support\Crawler\DummyCrawlService;

it('creates records for registered services', function (): void {
    app(CrawlServiceRegistry::class)->register(new DummyCrawlService('alpha', 'Alpha Service', 'http'));

    $this->artisan('crawl:sync-services')->assertSuccessful();

    $service = CrawlService::query()->where('key', 'alpha')->first();

    expect($service)->not->toBeNull()
        ->and($service->name)->toBe('Alpha Service')
        ->and($service->last_synced_at)->not->toBeNull();
});

it('is idempotent when run repeatedly', function (): void {
    app(CrawlServiceRegistry::class)->register(new DummyCrawlService('alpha', 'Alpha Service'));

    $this->artisan('crawl:sync-services')->assertSuccessful();
    $this->artisan('crawl:sync-services')->assertSuccessful();

    expect(CrawlService::query()->where('key', 'alpha')->count())->toBe(1);
});

it('seeds the service default schedule only on the first sync', function (): void {
    $this->artisan('crawl:sync-services')->assertSuccessful();

    $service = CrawlService::query()->where('key', 'linkedin-jobs')->firstOrFail();

    expect($service->schedule)->toBe('0 */12 * * *');

    $service->update(['schedule' => '0 * * * *']);

    $this->artisan('crawl:sync-services')->assertSuccessful();

    expect($service->fresh()->schedule)->toBe('0 * * * *');
});
