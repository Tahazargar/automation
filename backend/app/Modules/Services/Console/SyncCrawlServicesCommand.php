<?php

declare(strict_types=1);

namespace App\Modules\Services\Console;

use App\Modules\Services\Models\CrawlService;
use App\Modules\Services\Registry\CrawlServiceRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

final class SyncCrawlServicesCommand extends Command
{
    protected $signature = 'crawl:sync-services';

    protected $description = 'Create database records for every registered crawl service';

    public function handle(CrawlServiceRegistry $registry): int
    {
        $services = $registry->all();

        foreach ($services as $service) {
            $record = CrawlService::query()->firstOrNew(['key' => $service->key()]);

            $record->name = $service->name();
            $record->driver = $service->defaultDriver();
            $record->last_synced_at = CarbonImmutable::now();

            // Only seed defaults for new records so later syncs never overwrite
            // a schedule or enabled flag the operator has changed.
            if (! $record->exists) {
                $record->schedule = $service->defaultSchedule();
                $record->enabled = true;
            }

            $record->save();

            $this->info("Synced [{$service->key()}].");
        }

        $this->info(sprintf('Registered services synced: %d.', count($services)));

        return self::SUCCESS;
    }
}
