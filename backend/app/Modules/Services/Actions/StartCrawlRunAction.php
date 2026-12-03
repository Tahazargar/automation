<?php

declare(strict_types=1);

namespace App\Modules\Services\Actions;

use App\Modules\Crawler\Enums\CrawlRunStatus;
use App\Modules\Crawler\Enums\CrawlTrigger;
use App\Modules\Crawler\Jobs\RunCrawlServiceJob;
use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\Services\Models\CrawlService;
use App\Modules\Services\Registry\CrawlServiceRegistry;
use App\Support\Api\ApiErrorCode;
use App\Support\Exceptions\ApiException;
use Illuminate\Support\Facades\DB;

final class StartCrawlRunAction
{
    public function __construct(private readonly CrawlServiceRegistry $registry) {}

    public function execute(CrawlService $service, CrawlTrigger $trigger): CrawlRun
    {
        if (! $this->registry->has($service->key)) {
            throw new ApiException(
                "Crawl service [{$service->key}] is not registered.",
                ApiErrorCode::NotFound,
                404,
            );
        }

        $run = DB::transaction(function () use ($service, $trigger): CrawlRun {
            /** @var CrawlService $locked */
            $locked = CrawlService::query()
                ->whereKey($service->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $hasActiveRun = CrawlRun::query()
                ->where('service_key', $locked->key)
                ->active()
                ->exists();

            if ($hasActiveRun) {
                throw new ApiException(
                    'A crawl run is already in progress for this service.',
                    ApiErrorCode::Conflict,
                    409,
                );
            }

            return CrawlRun::query()->create([
                'service_key' => $locked->key,
                'service_name' => $locked->name,
                'trigger' => $trigger,
                'driver' => $locked->driver,
                'status' => CrawlRunStatus::Pending,
                'targets_total' => 0,
                'targets_processed' => 0,
                'items_found' => 0,
                'items_new' => 0,
                'items_updated' => 0,
                'errors_count' => 0,
                'settings' => is_array($locked->settings) ? $locked->settings : [],
            ]);
        });

        RunCrawlServiceJob::dispatch($run->id);

        return $run;
    }
}
