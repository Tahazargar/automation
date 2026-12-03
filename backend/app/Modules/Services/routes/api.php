<?php

declare(strict_types=1);

use App\Modules\Services\Http\Controllers\Api\V1\DashboardController;
use App\Modules\Services\Http\Controllers\Api\V1\ResultController;
use App\Modules\Services\Http\Controllers\Api\V1\RunController;
use App\Modules\Services\Http\Controllers\Api\V1\ServiceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('dashboard/stats', [DashboardController::class, 'stats']);

    Route::get('services', [ServiceController::class, 'index']);
    Route::get('services/{service:key}', [ServiceController::class, 'show']);
    Route::put('services/{service:key}', [ServiceController::class, 'update']);
    Route::post('services/{service:key}/runs', [RunController::class, 'store']);

    Route::get('runs', [RunController::class, 'index']);
    Route::get('runs/{run}', [RunController::class, 'show']);
    Route::get('runs/{run}/logs', [RunController::class, 'logs']);

    Route::get('results', [ResultController::class, 'index']);
    Route::get('results/{item}', [ResultController::class, 'show']);
});
