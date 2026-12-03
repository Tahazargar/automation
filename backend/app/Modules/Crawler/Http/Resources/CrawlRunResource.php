<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Http\Resources;

use App\Modules\Crawler\Data\CrawlRunData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property CrawlRunData $resource
 */
final class CrawlRunResource extends JsonResource
{
    public function __construct(CrawlRunData $resource)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'service_key' => $this->resource->serviceKey,
            'service_name' => $this->resource->serviceName,
            'trigger' => $this->resource->trigger,
            'driver' => $this->resource->driver,
            'status' => $this->resource->status,
            'targets_total' => $this->resource->targetsTotal,
            'targets_processed' => $this->resource->targetsProcessed,
            'items_found' => $this->resource->itemsFound,
            'items_new' => $this->resource->itemsNew,
            'items_updated' => $this->resource->itemsUpdated,
            'errors_count' => $this->resource->errorsCount,
            'error_message' => $this->resource->errorMessage,
            'started_at' => $this->resource->startedAt,
            'finished_at' => $this->resource->finishedAt,
            'duration_ms' => $this->resource->durationMs,
            'created_at' => $this->resource->createdAt,
        ];
    }
}
