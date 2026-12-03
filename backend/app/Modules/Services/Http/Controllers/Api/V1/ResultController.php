<?php

declare(strict_types=1);

namespace App\Modules\Services\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Crawler\Data\CrawlItemViewData;
use App\Modules\Crawler\Http\Resources\CrawlItemResource;
use App\Modules\Crawler\Models\CrawlItem;
use App\Modules\Crawler\Repositories\CrawlItemFilter;
use App\Modules\Services\Http\Requests\IndexResultsRequest;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

final class ResultController extends Controller
{
    public function index(IndexResultsRequest $request, CrawlItemFilter $filter): JsonResponse
    {
        $query = CrawlItem::query()->latest('id');

        $service = $request->validated('service');
        $search = $request->validated('q');
        $filter->apply(
            $query,
            is_string($service) ? $service : null,
            is_string($search) ? $search : null,
        );

        $perPage = (int) $request->validated('per_page', 20);
        $items = $query->paginate($perPage)->withQueryString();

        return ApiResponse::paginated(
            CrawlItemResource::collection(
                $items->through(static fn (CrawlItem $item): CrawlItemViewData => CrawlItemViewData::fromModel($item)),
            ),
        );
    }

    public function show(CrawlItem $item): JsonResponse
    {
        return ApiResponse::success(
            new CrawlItemResource(CrawlItemViewData::fromModel($item)),
        );
    }
}
