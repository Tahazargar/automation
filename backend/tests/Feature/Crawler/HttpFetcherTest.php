<?php

declare(strict_types=1);

use App\Modules\Crawler\Data\FetchRequest;
use App\Modules\Crawler\Exceptions\FetchFailedException;
use App\Modules\Crawler\Fetchers\HttpFetcher;
use App\Modules\Crawler\Proxies\NullProxyProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('fetches a page and returns a normalized response', function (): void {
    Http::fake([
        'example.com/*' => Http::response('<html>ok</html>', 200, ['X-Test' => 'yes']),
    ]);

    $response = (new HttpFetcher(new NullProxyProvider))
        ->fetch(new FetchRequest('https://example.com/page'));

    expect($response->status)->toBe(200)
        ->and($response->body)->toBe('<html>ok</html>')
        ->and($response->driver)->toBe('http')
        ->and($response->durationMs)->not->toBeNull();

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://example.com/page');
});

it('sends the configured user agent', function (): void {
    config(['crawler.user_agent' => 'TestBot/9']);
    Http::fake(['example.com/*' => Http::response('ok', 200)]);

    (new HttpFetcher(new NullProxyProvider))->fetch(new FetchRequest('https://example.com/'));

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('User-Agent', 'TestBot/9'));
});

it('respects an explicit user agent header', function (): void {
    config(['crawler.user_agent' => 'DefaultBot/1']);
    Http::fake(['example.com/*' => Http::response('ok', 200)]);

    (new HttpFetcher(new NullProxyProvider))->fetch(
        new FetchRequest('https://example.com/', 'GET', ['User-Agent' => 'LinkedInBot/2']),
    );

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('User-Agent', 'LinkedInBot/2'));
});

it('wraps connection failures in a fetch failed exception', function (): void {
    Http::fake(fn () => throw new ConnectionException('boom'));

    expect(fn () => (new HttpFetcher(new NullProxyProvider))->fetch(new FetchRequest('https://example.com/')))
        ->toThrow(FetchFailedException::class);
});
