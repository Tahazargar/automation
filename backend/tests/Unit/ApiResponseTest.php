<?php

declare(strict_types=1);

use App\Support\Api\ApiErrorCode;
use App\Support\Api\ApiResponse;

it('builds a success envelope', function (): void {
    $response = ApiResponse::success(['id' => 1], 'Done.', 201);

    expect($response->getStatusCode())->toBe(201)
        ->and($response->getData(true))->toBe([
            'success' => true,
            'message' => 'Done.',
            'data' => ['id' => 1],
        ]);
});

it('builds an error envelope with field errors', function (): void {
    $response = ApiResponse::error(
        ApiErrorCode::ValidationError,
        'Invalid.',
        422,
        ['email' => ['The email field is required.']],
    );

    expect($response->getStatusCode())->toBe(422)
        ->and($response->getData(true))->toBe([
            'success' => false,
            'message' => 'Invalid.',
            'code' => 'VALIDATION_ERROR',
            'errors' => ['email' => ['The email field is required.']],
        ]);
});
