<?php

declare(strict_types=1);

namespace App\Modules\Auth\Actions;

use App\Models\User;
use App\Modules\Auth\Data\RegisterData;
use Illuminate\Support\Facades\Auth;

final class RegisterUserAction
{
    public function execute(RegisterData $data): User
    {
        $user = User::query()->create([
            'name' => $data->name,
            'email' => $data->email,
            'password' => $data->password,
        ]);

        Auth::guard('web')->login($user);
        request()->session()->regenerate();

        return $user;
    }
}
