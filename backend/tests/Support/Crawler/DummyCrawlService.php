<?php

declare(strict_types=1);

namespace Tests\Support\Crawler;

use App\Modules\Crawler\Contracts\CrawlServiceInterface;
use App\Modules\Crawler\Data\CrawlItemData;
use App\Modules\Crawler\Data\CrawlServiceConfig;
use App\Modules\Crawler\Data\FetchRequest;
use App\Modules\Crawler\Data\FetchResponse;
use App\Modules\Crawler\Data\PersistResult;
use App\Modules\Crawler\Models\CrawlRun;
use Closure;

final class DummyCrawlService implements CrawlServiceInterface
{
    public int $afterRunCalls = 0;

    /**
     * @param  array<int, FetchRequest>  $targets
     * @param  (Closure(FetchResponse, CrawlServiceConfig): array<int, CrawlItemData>)|null  $parser
     * @param  (Closure(array<int, CrawlItemData>, CrawlRun): PersistResult)|null  $persister
     */
    public function __construct(
        private readonly string $key = 'dummy',
        private readonly string $name = 'Dummy Service',
        private readonly string $driver = 'http',
        private readonly array $targets = [],
        private readonly ?Closure $parser = null,
        private readonly ?Closure $persister = null,
    ) {}

    public function key(): string
    {
        return $this->key;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function defaultDriver(): string
    {
        return $this->driver;
    }

    public function defaultSchedule(): ?string
    {
        return null;
    }

    public function targets(CrawlServiceConfig $config): array
    {
        return $this->targets;
    }

    public function parse(FetchResponse $response, CrawlServiceConfig $config): array
    {
        if ($this->parser !== null) {
            return ($this->parser)($response, $config);
        }

        return [
            new CrawlItemData(
                uniqueKey: $response->url,
                payload: ['url' => $response->url],
                sourceUrl: $response->url,
            ),
        ];
    }

    public function persist(array $items, CrawlRun $run): PersistResult
    {
        if ($this->persister !== null) {
            return ($this->persister)($items, $run);
        }

        return new PersistResult(count($items), 0);
    }

    public function afterRun(CrawlRun $run): void
    {
        $this->afterRunCalls++;
    }
}
