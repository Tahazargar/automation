<?php

declare(strict_types=1);

namespace App\Modules\Services\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Crawler\Data\CrawlRunData;
use App\Modules\Crawler\Data\CrawlRunLogData;
use App\Modules\Crawler\Enums\CrawlTrigger;
use App\Modules\Crawler\Http\Resources\CrawlRunLogResource;
use App\Modules\Crawler\Http\Resources\CrawlRunResource;
use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\Crawler\Models\CrawlRunLog;
use App\Modules\Services\Actions\StartCrawlRunAction;
use App\Modules\Services\Http\Requests\IndexRunsRequest;
use App\Modules\Services\Models\CrawlService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class RunController extends Controller
{
    public function store(CrawlService $service, StartCrawlRunAction $startRun): JsonResponse
    {
        $run = $startRun->execute($service, CrawlTrigger::Manual);

        return ApiResponse::success(
            new CrawlRunResource(CrawlRunData::fromModel($run)),
            'Crawl run queued.',
            202,
        );
    }

    public function index(IndexRunsRequest $request): JsonResponse
    {
        $query = CrawlRun::query()->latest('id');

        $service = $request->validated('service');
        if (is_string($service) && $service !== '') {
            $query->where('service_key', $service);
        }

        $status = $request->validated('status');
        if (is_string($status) && $status !== '') {
            $query->where('status', $status);
        }

        $perPage = (int) $request->validated('per_page', 20);
        $runs = $query->paginate($perPage)->withQueryString();

        return ApiResponse::paginated(
            CrawlRunResource::collection(
                $runs->through(static fn (CrawlRun $run): CrawlRunData => CrawlRunData::fromModel($run)),
            ),
        );
    }

    public function show(CrawlRun $run): JsonResponse
    {
        return ApiResponse::success(new CrawlRunResource(CrawlRunData::fromModel($run)));
    }

    public function logs(CrawlRun $run, Request $request): JsonResponse
    {
        $perPage = min(100, max(1, $request->integer('per_page', 50)));
        $logs = $run->logs()->latest('id')->paginate($perPage);

        return ApiResponse::paginated(
            CrawlRunLogResource::collection(
                $logs->through(static fn (CrawlRunLog $log): CrawlRunLogData => CrawlRunLogData::fromModel($log)),
            ),
        );
    }
}
