<?php

declare(strict_types=1);

use App\Modules\Crawler\Data\Proxy;

it('builds a proxy url without credentials', function (): void {
    $proxy = new Proxy('10.0.0.1', 8080);

    expect($proxy->toUrl())->toBe('http://10.0.0.1:8080');
});

it('builds a proxy url with url-encoded credentials', function (): void {
    $proxy = new Proxy('proxy.example.com', 3128, 'https', 'user', 'p@ss word');

    expect($proxy->toUrl())->toBe('https://user:p%40ss%20word@proxy.example.com:3128');
});
