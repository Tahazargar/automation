<?php

declare(strict_types=1);

namespace App\Modules\Auth\Providers;

use App\Support\Modules\ModuleServiceProvider;

final class AuthServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Auth';
    }
}
