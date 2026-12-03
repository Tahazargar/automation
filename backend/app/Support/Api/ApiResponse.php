<?php

declare(strict_types=1);

namespace App\Support\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Builds the single JSON envelope used by every API endpoint:
 * { success, message, data, meta?, links? } or { success, message, code, errors? }.
 */
final class ApiResponse
{
    /**
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $links
     */
    public static function success(
        mixed $data = null,
        ?string $message = null,
        int $status = 200,
        array $meta = [],
        array $links = [],
    ): JsonResponse {
        if ($data instanceof JsonResource) {
            $data = $data->resolve(request());
        }

        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        if ($links !== []) {
            $payload['links'] = $links;
        }

        return response()->json($payload, $status);
    }

    public static function paginated(AnonymousResourceCollection $collection, ?string $message = null): JsonResponse
    {
        /** @var array{data?: mixed, meta?: array<string, mixed>, links?: array<string, mixed>} $resolved */
        $resolved = $collection->response()->getData(true);

        return self::success(
            $resolved['data'] ?? [],
            $message,
            200,
            $resolved['meta'] ?? [],
            $resolved['links'] ?? [],
        );
    }

    /**
     * @param  array<string, array<int, string>>  $errors
     */
    public static function error(
        ApiErrorCode|string $code,
        string $message,
        int $status,
        array $errors = [],
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
            'code' => $code instanceof ApiErrorCode ? $code->value : $code,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
