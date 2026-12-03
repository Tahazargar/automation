<?php

declare(strict_types=1);

use App\Support\Api\ApiErrorCode;
use App\Support\Api\ApiResponse;
use App\Support\Exceptions\ApiException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Enables the Sanctum SPA cookie flow for requests coming from the
        // configured stateful domains (the Next.js dashboard).
        $middleware->statefulApi();

        // Nginx terminates TLS and forwards X-Forwarded-* headers. Trusting the
        // proxy keeps client IPs (rate limiting) and the https scheme correct.
        // The app container is never published directly, so "any" is safe here.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ValidationException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::error(
                ApiErrorCode::ValidationError,
                'The given data was invalid.',
                422,
                $e->errors(),
            );
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::error(ApiErrorCode::Unauthenticated, 'Unauthenticated.', 401);
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::error(ApiErrorCode::Forbidden, 'This action is unauthorized.', 403);
        });

        $exceptions->render(function (ApiException $e, Request $request) {
            return ApiResponse::error($e->errorCode, $e->getMessage(), $e->status, $e->errors);
        });

        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::error(ApiErrorCode::NotFound, 'Resource not found.', 404);
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::error(ApiErrorCode::NotFound, 'Resource not found.', 404);
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ApiResponse::error(ApiErrorCode::MethodNotAllowed, 'Method not allowed.', 405);
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            return ApiResponse::error(
                ApiErrorCode::TooManyRequests,
                'Too many requests. Please try again later.',
                429,
            );
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $code = match ($e->getStatusCode()) {
                403 => ApiErrorCode::Forbidden,
                404 => ApiErrorCode::NotFound,
                405 => ApiErrorCode::MethodNotAllowed,
                429 => ApiErrorCode::TooManyRequests,
                default => ApiErrorCode::BadRequest,
            };

            return ApiResponse::error(
                $code,
                $e->getMessage() !== '' ? $e->getMessage() : 'Request failed.',
                $e->getStatusCode(),
            );
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            report($e);

            return ApiResponse::error(
                ApiErrorCode::ServerError,
                config('app.debug') ? $e->getMessage() : 'An unexpected error occurred.',
                500,
            );
        });
    })->create();
