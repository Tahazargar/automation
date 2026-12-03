<?php

declare(strict_types=1);

namespace App\Modules\Services\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Crawler\Enums\CrawlRunStatus;
use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\Services\Data\DashboardStatsData;
use App\Modules\Services\Models\CrawlService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

final class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        $finished = CrawlRun::query()
            ->whereIn('status', [
                CrawlRunStatus::Completed->value,
                CrawlRunStatus::Failed->value,
                CrawlRunStatus::Aborted->value,
            ])
            ->count();

        $succeeded = CrawlRun::query()
            ->where('status', CrawlRunStatus::Completed->value)
            ->count();

        $data = new DashboardStatsData(
            servicesTotal: CrawlService::query()->count(),
            servicesEnabled: CrawlService::query()->where('enabled', true)->count(),
            runsTotal: CrawlRun::query()->count(),
            runsToday: CrawlRun::query()->where('created_at', '>=', now()->startOfDay())->count(),
            activeRuns: CrawlRun::query()->active()->count(),
            itemsNewTotal: (int) CrawlRun::query()->sum('items_new'),
            successRate: $finished > 0 ? round($succeeded / $finished * 100, 1) : null,
        );

        return ApiResponse::success($data->toArray());
    }
}
