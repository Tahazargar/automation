<?php

declare(strict_types=1);

namespace App\Modules\Services\Http\Resources;

use App\Modules\Services\Data\CrawlServiceData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property CrawlServiceData $resource
 */
final class CrawlServiceResource extends JsonResource
{
    public function __construct(CrawlServiceData $resource)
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
            'key' => $this->resource->key,
            'name' => $this->resource->name,
            'driver' => $this->resource->driver,
            'schedule' => $this->resource->schedule,
            'enabled' => $this->resource->enabled,
            'settings' => $this->resource->settings,
            'last_synced_at' => $this->resource->lastSyncedAt,
        ];
    }
}
