<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\RootController;
use Illuminate\Support\Facades\Route;

Route::get('/', RootController::class);
