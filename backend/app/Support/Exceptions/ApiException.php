<?php

declare(strict_types=1);

namespace App\Support\Exceptions;

use App\Support\Api\ApiErrorCode;
use RuntimeException;
use Throwable;

/**
 * Domain exception that maps directly onto the API error envelope.
 */
class ApiException extends RuntimeException
{
    /**
     * @param  array<string, array<int, string>>  $errors
     */
    public function __construct(
        string $message,
        public readonly ApiErrorCode $errorCode = ApiErrorCode::BadRequest,
        public readonly int $status = 400,
        public readonly array $errors = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
