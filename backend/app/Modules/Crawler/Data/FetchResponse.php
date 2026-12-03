<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Data;

use App\Modules\Crawler\Parsing\HtmlDocument;

final class FetchResponse
{
    /**
     * @param  array<string, mixed>  $headers
     */
    public function __construct(
        public readonly string $url,
        public readonly int $status,
        public readonly string $body,
        public readonly array $headers = [],
        public readonly ?int $durationMs = null,
        public readonly string $driver = 'http',
    ) {}

    public function isSuccessful(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function html(): HtmlDocument
    {
        return HtmlDocument::fromString($this->body);
    }
}
