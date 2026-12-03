<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Actions\LoginUserAction;
use App\Modules\Auth\Actions\LogoutUserAction;
use App\Modules\Auth\Actions\RegisterUserAction;
use App\Modules\Auth\Data\LoginData;
use App\Modules\Auth\Data\RegisterData;
use App\Modules\Auth\Data\UserData;
use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Http\Requests\RegisterRequest;
use App\Modules\Auth\Http\Resources\UserResource;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AuthController extends Controller
{
    public function __construct(
        private readonly RegisterUserAction $registerUser,
        private readonly LoginUserAction $loginUser,
        private readonly LogoutUserAction $logoutUser,
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->registerUser->execute(RegisterData::from($request->validated()));

        return ApiResponse::success(
            new UserResource(UserData::fromModel($user)),
            'Registered successfully.',
            201,
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->loginUser->execute(LoginData::from($request->validated()));

        return ApiResponse::success(
            new UserResource(UserData::fromModel($user)),
            'Logged in successfully.',
        );
    }

    public function logout(): JsonResponse
    {
        $this->logoutUser->execute();

        return ApiResponse::success(null, 'Logged out successfully.');
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::success(new UserResource(UserData::fromModel($user)));
    }
}
