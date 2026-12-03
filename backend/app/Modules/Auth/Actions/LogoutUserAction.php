<?php

declare(strict_types=1);

namespace App\Modules\Auth\Actions;

use Illuminate\Support\Facades\Auth;

final class LogoutUserAction
{
    public function execute(): void
    {
        Auth::guard('web')->logout();

        $session = request()->session();
        $session->invalidate();
        $session->regenerateToken();
    }
}
