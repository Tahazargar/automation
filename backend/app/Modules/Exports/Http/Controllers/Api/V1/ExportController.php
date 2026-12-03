<?php

declare(strict_types=1);

namespace App\Modules\Exports\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Exports\Actions\CreateExportAction;
use App\Modules\Exports\Data\ExportData;
use App\Modules\Exports\Enums\ExportFormat;
use App\Modules\Exports\Enums\ExportStatus;
use App\Modules\Exports\Http\Requests\CreateExportRequest;
use App\Modules\Exports\Http\Resources\ExportResource;
use App\Modules\Exports\Models\Export;
use App\Support\Api\ApiErrorCode;
use App\Support\Api\ApiResponse;
use App\Support\Exceptions\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, $request->integer('per_page', 20)));

        /** @var User $user */
        $user = $request->user();

        $exports = Export::query()
            ->where('user_id', $user->getKey())
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return ApiResponse::paginated(
            ExportResource::collection(
                $exports->through(static fn (Export $export): ExportData => ExportData::fromModel($export)),
            ),
        );
    }

    public function store(CreateExportRequest $request, CreateExportAction $createExport): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $format = ExportFormat::from((string) $request->validated('format'));
        $filters = array_filter([
            'service' => $request->validated('service'),
            'q' => $request->validated('q'),
        ], static fn (mixed $value): bool => is_string($value) && $value !== '');

        $export = $createExport->execute($user, $format, $filters);

        return ApiResponse::success(
            new ExportResource(ExportData::fromModel($export)),
            'Export queued.',
            202,
        );
    }

    public function show(Request $request, Export $export): JsonResponse
    {
        $this->ensureOwned($request, $export);

        return ApiResponse::success(new ExportResource(ExportData::fromModel($export)));
    }

    public function download(Request $request, Export $export): StreamedResponse
    {
        $this->ensureOwned($request, $export);

        if ($export->status !== ExportStatus::Completed || $export->file_path === null) {
            throw new ApiException(
                'This export is not ready for download yet.',
                ApiErrorCode::Conflict,
                409,
            );
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($export->file_path)) {
            throw new ApiException(
                'The exported file is no longer available.',
                ApiErrorCode::NotFound,
                404,
            );
        }

        return $disk->download(
            $export->file_path,
            $export->file_name ?? basename($export->file_path),
            ['Content-Type' => $export->format->mimeType()],
        );
    }

    private function ensureOwned(Request $request, Export $export): void
    {
        /** @var User $user */
        $user = $request->user();

        if ($export->user_id !== $user->getKey()) {
            throw new ApiException('Export not found.', ApiErrorCode::NotFound, 404);
        }
    }
}
