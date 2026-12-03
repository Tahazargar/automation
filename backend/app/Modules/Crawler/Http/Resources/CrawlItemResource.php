<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Http\Resources;

use App\Modules\Crawler\Data\CrawlItemViewData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property CrawlItemViewData $resource
 */
final class CrawlItemResource extends JsonResource
{
    public function __construct(CrawlItemViewData $resource)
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
            'unique_key' => $this->resource->uniqueKey,
            'payload' => $this->resource->payload,
            'source_url' => $this->resource->sourceUrl,
            'first_seen_at' => $this->resource->firstSeenAt,
            'last_seen_at' => $this->resource->lastSeenAt,
        ];
    }
}
