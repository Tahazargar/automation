<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Exceptions;

use App\Modules\Crawler\Data\FetchResponse;
use RuntimeException;
use Throwable;

final class FetchFailedException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?FetchResponse $response = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
