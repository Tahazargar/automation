<?php

declare(strict_types=1);

use App\Modules\Crawler\Data\CrawlItemData;
use App\Modules\Crawler\Models\CrawlItem;
use App\Modules\Crawler\Repositories\CrawlItemRepository;

it('inserts new items and reports counts', function (): void {
    $result = app(CrawlItemRepository::class)->upsertMany('svc', [
        new CrawlItemData('a', ['v' => 1], 'https://x/a'),
        new CrawlItemData('b', ['v' => 1], 'https://x/b'),
    ]);

    expect($result->newCount)->toBe(2)
        ->and($result->updatedCount)->toBe(0)
        ->and($result->total())->toBe(2)
        ->and(CrawlItem::query()->where('service_key', 'svc')->count())->toBe(2);
});

it('updates existing items and refreshes their payload', function (): void {
    $repository = app(CrawlItemRepository::class);
    $repository->upsertMany('svc', [new CrawlItemData('a', ['v' => 1], 'https://x/a')]);

    $result = $repository->upsertMany('svc', [new CrawlItemData('a', ['v' => 2], 'https://x/a')]);

    expect($result->newCount)->toBe(0)
        ->and($result->updatedCount)->toBe(1);

    $item = CrawlItem::query()->where('service_key', 'svc')->where('unique_key', 'a')->firstOrFail();
    expect($item->payload)->toBe(['v' => 2]);
});

it('scopes uniqueness per service', function (): void {
    $repository = app(CrawlItemRepository::class);
    $repository->upsertMany('one', [new CrawlItemData('same', ['v' => 1])]);

    $result = $repository->upsertMany('two', [new CrawlItemData('same', ['v' => 1])]);

    expect($result->newCount)->toBe(1)
        ->and(CrawlItem::query()->count())->toBe(2);
});
