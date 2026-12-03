<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Contracts;

use App\Modules\Crawler\Data\FetchRequest;
use App\Modules\Crawler\Data\FetchResponse;
use App\Modules\Crawler\Exceptions\FetchFailedException;

interface FetcherInterface
{
    public function driver(): string;

    /**
     * @throws FetchFailedException
     */
    public function fetch(FetchRequest $request): FetchResponse;
}
