<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Fetchers;

use App\Modules\Crawler\Contracts\FetcherInterface;
use App\Modules\Crawler\Contracts\ProxyProviderInterface;
use App\Modules\Crawler\Data\FetchRequest;
use App\Modules\Crawler\Data\FetchResponse;
use App\Modules\Crawler\Exceptions\FetchFailedException;
use JsonException;
use Symfony\Component\Process\Process;

final class BrowserFetcher implements FetcherInterface
{
    public function __construct(private readonly ProxyProviderInterface $proxies) {}

    public function driver(): string
    {
        return 'browser';
    }

    public function fetch(FetchRequest $request): FetchResponse
    {
        $script = (string) config('crawler.browser.script');

        if (! is_file($script)) {
            throw new FetchFailedException("Browser fetch script not found at [{$script}].");
        }

        $proxy = $request->proxy ?? $this->proxies->provide($request->domain());
        $timeout = $request->timeout ?? (int) config('crawler.browser.timeout');
        $userAgent = $this->header($request->headers, 'User-Agent')
            ?? (string) config('crawler.user_agent');

        try {
            $payload = json_encode([
                'url' => $request->url,
                'method' => $request->method,
                'headers' => $this->withoutHeader($request->headers, 'User-Agent'),
                'timeout_ms' => $timeout * 1000,
                'user_agent' => $userAgent,
                'proxy' => $proxy?->toUrl(),
            ], JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new FetchFailedException('Unable to build the browser payload.', previous: $exception);
        }

        $process = new Process([
            (string) config('crawler.browser.node_binary'),
            $script,
        ]);
        $process->setInput($payload);
        $process->setTimeout((float) ($timeout + 10));
        $process->run();

        if (! $process->isSuccessful()) {
            throw new FetchFailedException(
                'Browser fetch failed: '.trim($process->getErrorOutput() !== '' ? $process->getErrorOutput() : $process->getOutput()),
            );
        }

        try {
            /** @var array{status?: int, body?: string, url?: string, duration_ms?: int} $data */
            $data = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new FetchFailedException('Browser fetch returned invalid JSON.', previous: $exception);
        }

        return new FetchResponse(
            url: $data['url'] ?? $request->url,
            status: (int) ($data['status'] ?? 0),
            body: (string) ($data['body'] ?? ''),
            durationMs: isset($data['duration_ms']) ? (int) $data['duration_ms'] : null,
            driver: 'browser',
        );
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function header(array $headers, string $name): ?string
    {
        foreach ($headers as $key => $value) {
            if (strcasecmp((string) $key, $name) === 0) {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $headers
     * @return array<string, string>
     */
    private function withoutHeader(array $headers, string $name): array
    {
        foreach (array_keys($headers) as $key) {
            if (strcasecmp((string) $key, $name) === 0) {
                unset($headers[$key]);
            }
        }

        return $headers;
    }
}
