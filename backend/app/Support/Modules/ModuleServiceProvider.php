<?php

declare(strict_types=1);

namespace App\Support\Modules;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Base provider for every module under app/Modules.
 *
 * Modules own their routes, migrations and bindings. The core application only
 * knows about the module contract, never about module internals.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    abstract protected function moduleName(): string;

    public function boot(): void
    {
        $basePath = app_path('Modules/'.$this->moduleName());

        if (is_file($basePath.'/routes/api.php')) {
            Route::middleware('api')
                ->prefix('api/v1')
                ->name(strtolower($this->moduleName()).'.')
                ->group($basePath.'/routes/api.php');
        }

        if (is_dir($basePath.'/database/migrations')) {
            $this->loadMigrationsFrom($basePath.'/database/migrations');
        }
    }
}
