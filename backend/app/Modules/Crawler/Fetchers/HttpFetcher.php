<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Fetchers;

use App\Modules\Crawler\Contracts\FetcherInterface;
use App\Modules\Crawler\Contracts\ProxyProviderInterface;
use App\Modules\Crawler\Data\FetchRequest;
use App\Modules\Crawler\Data\FetchResponse;
use App\Modules\Crawler\Exceptions\FetchFailedException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class HttpFetcher implements FetcherInterface
{
    public function __construct(private readonly ProxyProviderInterface $proxies) {}

    public function driver(): string
    {
        return 'http';
    }

    public function fetch(FetchRequest $request): FetchResponse
    {
        $startedAt = microtime(true);
        $proxy = $request->proxy ?? $this->proxies->provide($request->domain());

        $headers = array_merge([
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.9',
        ], $request->headers);

        $pending = Http::withHeaders($headers)
            ->timeout($request->timeout ?? (int) config('crawler.timeout'))
            ->connectTimeout((int) config('crawler.connect_timeout'))
            ->withOptions(['allow_redirects' => ['max' => 5]]);

        if (! $this->hasHeader($headers, 'User-Agent')) {
            $pending = $pending->withUserAgent((string) config('crawler.user_agent'));
        }

        if ($proxy !== null) {
            $pending = $this->withProxy($pending, $proxy->toUrl());
        }

        try {
            $response = $pending->send($request->method, $request->url);
        } catch (ConnectionException $exception) {
            throw new FetchFailedException(
                "Request to {$request->url} failed: {$exception->getMessage()}",
                previous: $exception,
            );
        }

        return new FetchResponse(
            url: $request->url,
            status: $response->status(),
            body: $response->body(),
            headers: $response->headers(),
            durationMs: (int) round((microtime(true) - $startedAt) * 1000),
            driver: 'http',
        );
    }

    private function withProxy(PendingRequest $pending, string $proxy): PendingRequest
    {
        return $pending->withOptions(['proxy' => $proxy]);
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function hasHeader(array $headers, string $name): bool
    {
        foreach (array_keys($headers) as $key) {
            if (strcasecmp((string) $key, $name) === 0) {
                return true;
            }
        }

        return false;
    }
}
