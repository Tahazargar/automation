<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Http\Resources;

use App\Modules\Crawler\Data\CrawlRunLogData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property CrawlRunLogData $resource
 */
final class CrawlRunLogResource extends JsonResource
{
    public function __construct(CrawlRunLogData $resource)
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
            'level' => $this->resource->level,
            'message' => $this->resource->message,
            'context' => $this->resource->context,
            'created_at' => $this->resource->createdAt,
        ];
    }
}
