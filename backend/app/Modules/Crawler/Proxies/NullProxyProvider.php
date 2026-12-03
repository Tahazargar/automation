<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Proxies;

use App\Modules\Crawler\Contracts\ProxyProviderInterface;
use App\Modules\Crawler\Data\Proxy;

final class NullProxyProvider implements ProxyProviderInterface
{
    public function provide(?string $domain = null): ?Proxy
    {
        return null;
    }
}
