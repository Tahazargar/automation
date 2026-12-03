<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Contracts;

use App\Modules\Crawler\Data\Proxy;

interface ProxyProviderInterface
{
    public function provide(?string $domain = null): ?Proxy;
}
