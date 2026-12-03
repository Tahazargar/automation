<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// The dashboard is served by Next.js; the API host only answers health checks.
Route::redirect('/', '/up');
