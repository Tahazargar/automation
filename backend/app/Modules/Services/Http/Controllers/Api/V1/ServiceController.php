<?php

declare(strict_types=1);

namespace App\Modules\Services\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Services\Data\CrawlServiceData;
use App\Modules\Services\Http\Requests\UpdateServiceRequest;
use App\Modules\Services\Http\Resources\CrawlServiceResource;
use App\Modules\Services\Models\CrawlService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

final class ServiceController extends Controller
{
    public function index(): JsonResponse
    {
        $services = CrawlService::query()->orderBy('name')->get();

        return ApiResponse::success(
            CrawlServiceResource::collection(
                $services->map(static fn (CrawlService $service): CrawlServiceData => CrawlServiceData::fromModel($service)),
            ),
        );
    }

    public function show(CrawlService $service): JsonResponse
    {
        return ApiResponse::success(
            new CrawlServiceResource(CrawlServiceData::fromModel($service)),
        );
    }

    public function update(UpdateServiceRequest $request, CrawlService $service): JsonResponse
    {
        $data = $request->validated();

        if (array_key_exists('settings', $data)) {
            $merged = is_array($service->settings) ? $service->settings : [];

            /** @var array<string, mixed> $incoming */
            $incoming = $data['settings'];

            foreach ($incoming as $key => $value) {
                if ($value === null) {
                    unset($merged[$key]);
                } else {
                    $merged[$key] = $value;
                }
            }

            $data['settings'] = $merged;
        }

        $service->update($data);

        return ApiResponse::success(
            new CrawlServiceResource(CrawlServiceData::fromModel($service->refresh())),
            'Service updated.',
        );
    }
}
