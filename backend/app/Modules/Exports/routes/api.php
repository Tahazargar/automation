<?php

declare(strict_types=1);

use App\Modules\Exports\Http\Controllers\Api\V1\ExportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('exports', [ExportController::class, 'index']);
    Route::post('exports', [ExportController::class, 'store']);
    Route::get('exports/{export}', [ExportController::class, 'show']);
    Route::get('exports/{export}/download', [ExportController::class, 'download']);
});
