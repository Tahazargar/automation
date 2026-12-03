<?php

declare(strict_types=1);

namespace App\Modules\Exports\Http\Resources;

use App\Modules\Exports\Data\ExportData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property ExportData $resource
 */
final class ExportResource extends JsonResource
{
    public function __construct(ExportData $resource)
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
            'format' => $this->resource->format,
            'status' => $this->resource->status,
            'file_name' => $this->resource->fileName,
            'rows_count' => $this->resource->rowsCount,
            'error_message' => $this->resource->errorMessage,
            'created_at' => $this->resource->createdAt,
            'finished_at' => $this->resource->finishedAt,
            'download_url' => $this->resource->downloadUrl,
        ];
    }
}
