<?php

declare(strict_types=1);

namespace App\Modules\Exports\Providers;

use App\Modules\Exports\Services\ResultExporter;
use App\Support\Modules\ModuleServiceProvider;

final class ExportsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ResultExporter::class);
    }

    protected function moduleName(): string
    {
        return 'Exports';
    }
}
