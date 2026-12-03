<?php

declare(strict_types=1);

use App\Modules\Notifications\Http\Controllers\Api\V1\NotificationSettingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('notification-settings', [NotificationSettingController::class, 'index']);
    Route::put('notification-settings', [NotificationSettingController::class, 'update']);
    Route::post('notification-settings/test', [NotificationSettingController::class, 'test']);
});
