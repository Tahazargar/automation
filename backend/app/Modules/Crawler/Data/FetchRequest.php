<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Data;

final class FetchRequest
{
    /**
     * @param  array<string, string>  $headers
     */
    public function __construct(
        public readonly string $url,
        public readonly string $method = 'GET',
        public readonly array $headers = [],
        public readonly ?int $timeout = null,
        public readonly ?Proxy $proxy = null,
    ) {}

    public function domain(): string
    {
        $host = parse_url($this->url, PHP_URL_HOST);

        return is_string($host) ? strtolower($host) : '';
    }
}
