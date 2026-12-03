<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Repositories;

use App\Modules\Crawler\Data\CrawlItemData;
use App\Modules\Crawler\Data\PersistResult;
use App\Modules\Crawler\Models\CrawlItem;
use Carbon\CarbonImmutable;

final class CrawlItemRepository
{
    /**
     * @param  array<int, CrawlItemData>  $items
     */
    public function upsertMany(string $serviceKey, array $items, ?int $runId = null): PersistResult
    {
        $new = 0;
        $updated = 0;
        $now = CarbonImmutable::now();

        foreach ($items as $item) {
            $existing = CrawlItem::query()
                ->where('service_key', $serviceKey)
                ->where('unique_key', $item->uniqueKey)
                ->first();

            if ($existing !== null) {
                $existing->fill([
                    'payload' => $item->payload,
                    'source_url' => $item->sourceUrl,
                    'last_seen_at' => $now,
                    'last_run_id' => $runId,
                ])->save();
                $updated++;

                continue;
            }

            CrawlItem::query()->create([
                'service_key' => $serviceKey,
                'unique_key' => $item->uniqueKey,
                'payload' => $item->payload,
                'source_url' => $item->sourceUrl,
                'first_seen_at' => $item->crawledAt ?? $now,
                'last_seen_at' => $now,
                'last_run_id' => $runId,
            ]);
            $new++;
        }

        return new PersistResult($new, $updated);
    }
}
