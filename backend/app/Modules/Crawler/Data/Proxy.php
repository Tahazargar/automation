<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Data;

final class Proxy
{
    public function __construct(
        public readonly string $host,
        public readonly int $port,
        public readonly string $protocol = 'http',
        public readonly ?string $username = null,
        public readonly ?string $password = null,
    ) {}

    public function toUrl(): string
    {
        $credentials = $this->username !== null
            ? rawurlencode($this->username).':'.rawurlencode($this->password ?? '').'@'
            : '';

        return sprintf('%s://%s%s:%d', $this->protocol, $credentials, $this->host, $this->port);
    }
}
