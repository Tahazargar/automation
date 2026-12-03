<?php

declare(strict_types=1);

namespace App\Modules\LinkedInJobs\Services;

use App\Modules\Crawler\Contracts\CrawlServiceInterface;
use App\Modules\Crawler\Contracts\FetcherFactoryInterface;
use App\Modules\Crawler\Contracts\RequestThrottleInterface;
use App\Modules\Crawler\Contracts\Sleeper;
use App\Modules\Crawler\Data\CrawlItemData;
use App\Modules\Crawler\Data\CrawlServiceConfig;
use App\Modules\Crawler\Data\FetchRequest;
use App\Modules\Crawler\Data\FetchResponse;
use App\Modules\Crawler\Data\PersistResult;
use App\Modules\Crawler\Logging\CrawlRunLogger;
use App\Modules\Crawler\Models\CrawlItem;
use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\Crawler\Repositories\CrawlItemRepository;
use App\Modules\LinkedInJobs\Parsing\LinkedInJobsParser;
use Carbon\CarbonImmutable;
use RuntimeException;
use Throwable;

/**
 * Crawls LinkedIn's public (guest) job search and, optionally, the detail page
 * of every job seen in the run.
 *
 * The guest endpoint returns an HTML fragment of job cards, so no login or API
 * key is required. Detail pages are fetched conservatively: only for items
 * missing a description or older than `detail_refresh_days`, capped by
 * `max_details`, and paused after repeated failures to avoid a block.
 */
final class LinkedInJobsService implements CrawlServiceInterface
{
    private const MAX_DETAILS_CAP = 50;

    private const DETAIL_FAILURE_LIMIT = 3;

    /** @var array<string, string> */
    private array $cookies = [];

    /** @var array<string, string> */
    private const WORKPLACE_CODES = [
        'onsite' => '1',
        'on-site' => '1',
        'office' => '1',
        'remote' => '2',
        'hybrid' => '3',
    ];

    public function __construct(
        private readonly CrawlItemRepository $items,
        private readonly LinkedInJobsParser $parser,
        private readonly FetcherFactoryInterface $fetchers,
        private readonly RequestThrottleInterface $throttle,
        private readonly Sleeper $sleeper,
        private readonly CrawlRunLogger $logger,
    ) {}

    public function key(): string
    {
        return 'linkedin-jobs';
    }

    public function name(): string
    {
        return 'LinkedIn Public Jobs';
    }

    public function defaultDriver(): string
    {
        return 'http';
    }

    /**
     * Deliberately infrequent: one run every 12 hours keeps public LinkedIn
     * traffic low and reduces the chance of being rate limited.
     */
    public function defaultSchedule(): string
    {
        return (string) config('linkedin.schedule');
    }

    /**
     * @return array<int, FetchRequest>
     */
    public function targets(CrawlServiceConfig $config): array
    {
        $settings = $config->settings;

        $explicitUrls = $this->stringList($settings['urls'] ?? null);
        if ($explicitUrls !== []) {
            return array_map(
                fn (string $url): FetchRequest => new FetchRequest($url, 'GET', $this->headers()),
                $explicitUrls,
            );
        }

        $keywords = $this->keywords($settings);
        $location = $this->stringSetting($settings, 'location') ?? (string) config('linkedin.location');
        $pages = max(1, (int) ($settings['pages'] ?? config('linkedin.pages')));
        $pageSize = max(1, (int) config('linkedin.page_size'));

        $requests = [];

        foreach ($keywords as $keyword) {
            for ($page = 0; $page < $pages; $page++) {
                $requests[] = new FetchRequest(
                    $this->searchUrl($keyword, $location, $page * $pageSize, $settings),
                    'GET',
                    $this->headers(),
                );
            }
        }

        return $requests;
    }

    /**
     * @return array<int, CrawlItemData>
     */
    public function parse(FetchResponse $response, CrawlServiceConfig $config): array
    {
        $this->captureCookies($response);

        return $this->parser->parseSearch(
            $response->html(),
            $this->workplaceFilter($config->settings) === '2',
            $this->easyApplyOnly($config->settings),
        );
    }

    /**
     * @param  array<int, CrawlItemData>  $items
     */
    public function persist(array $items, CrawlRun $run): PersistResult
    {
        return $this->items->upsertMany($this->key(), $items, $run->id);
    }

    /**
     * Enriches the items seen in this run with their detail page.
     */
    public function afterRun(CrawlRun $run): void
    {
        $settings = CrawlServiceConfig::fromRun($run)->settings;

        if (! $this->boolSetting($settings, 'fetch_details', (bool) config('linkedin.fetch_details'))) {
            return;
        }

        $limit = $this->intSetting(
            $settings,
            'max_details',
            (int) config('linkedin.max_details'),
            0,
            self::MAX_DETAILS_CAP,
        );

        if ($limit === 0) {
            return;
        }

        $refreshDays = $this->intSetting(
            $settings,
            'detail_refresh_days',
            (int) config('linkedin.detail_refresh_days'),
            1,
            365,
        );

        $delayMs = $this->intSetting(
            $settings,
            'detail_delay_ms',
            (int) config('linkedin.detail_delay_ms'),
            0,
            60000,
        );

        $cutoff = CarbonImmutable::now()->subDays($refreshDays);

        $candidates = $run->items()
            ->where('service_key', $this->key())
            ->whereNotNull('source_url')
            ->orderBy('id')
            ->get()
            ->filter(fn (CrawlItem $item): bool => $this->needsDetails($item, $cutoff))
            ->take($limit);

        if ($candidates->isEmpty()) {
            return;
        }

        $detailDriver = $this->stringSetting($settings, 'detail_driver') ?? $run->driver;
        $fetcher = $this->fetchers->make($detailDriver);
        $fetched = 0;
        $failed = 0;
        $consecutiveFailures = 0;

        foreach ($candidates as $item) {
            $url = $this->detailUrl($item);

            if ($url === null) {
                continue;
            }

            $this->throttle->waitFor((new FetchRequest($url))->domain());

            try {
                $response = $fetcher->fetch(new FetchRequest($url, 'GET', $this->detailHeaders()));

                if (in_array($response->status, [429, 999], true)) {
                    $this->logger->warning(
                        $run,
                        'LinkedIn rate limit reached; stopping detail fetching for this run.',
                        ['status' => $response->status, 'url' => $url],
                    );

                    break;
                }

                if (! $response->isSuccessful()) {
                    throw new RuntimeException("Detail page returned HTTP {$response->status}.");
                }

                $detail = $this->parser->parseDetail($response->html());

                if ($detail === []) {
                    throw new RuntimeException('No detail fields could be parsed.');
                }

                $item->update([
                    'payload' => array_merge($item->payload ?? [], $detail),
                ]);

                $fetched++;
                $consecutiveFailures = 0;

                $this->logger->info($run, 'Job detail fetched.', [
                    'url' => $url,
                    'remote' => $detail['remote'] ?? null,
                    'easy_apply' => $detail['easy_apply'] ?? null,
                ]);
            } catch (Throwable $exception) {
                $failed++;
                $consecutiveFailures++;

                $this->logger->warning($run, 'Job detail failed.', [
                    'url' => $url,
                    'error' => $exception->getMessage(),
                ]);

                if ($consecutiveFailures >= self::DETAIL_FAILURE_LIMIT) {
                    $this->logger->warning($run, 'Pausing detail fetching after repeated failures.');

                    break;
                }
            }

            $this->sleeper->sleep(max($this->throttle->randomDelayMs(), $delayMs));
        }

        $this->logger->info($run, 'Job details finished.', [
            'fetched' => $fetched,
            'failed' => $failed,
        ]);
    }

    private function needsDetails(CrawlItem $item, CarbonImmutable $cutoff): bool
    {
        $payload = $item->payload ?? [];

        if (! isset($payload['description'])) {
            return true;
        }

        $fetchedAt = $payload['detail_fetched_at'] ?? null;

        if (! is_string($fetchedAt)) {
            return true;
        }

        try {
            return CarbonImmutable::parse($fetchedAt)->lessThan($cutoff);
        } catch (Throwable) {
            return true;
        }
    }

    /**
     * The guest job-posting API returns the same fragment LinkedIn renders for
     * "show more" and is far less likely to trigger the bot challenge than the
     * public job page.
     */
    private function detailUrl(CrawlItem $item): ?string
    {
        if (preg_match('/^\d+$/', $item->unique_key) === 1) {
            return rtrim((string) config('linkedin.detail_url'), '/').'/'.$item->unique_key;
        }

        return $item->source_url;
    }

    private function captureCookies(FetchResponse $response): void
    {
        foreach ($response->headers as $name => $values) {
            if (strcasecmp((string) $name, 'Set-Cookie') !== 0) {
                continue;
            }

            foreach (is_array($values) ? $values : [$values] as $header) {
                if (! is_string($header)) {
                    continue;
                }

                $pair = explode(';', $header, 2)[0];

                if (! str_contains($pair, '=')) {
                    continue;
                }

                [$cookieName, $cookieValue] = explode('=', $pair, 2);
                $cookieName = trim($cookieName);

                if ($cookieName === '') {
                    continue;
                }

                $this->cookies[$cookieName] = trim($cookieValue, " \t\"");
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function detailHeaders(): array
    {
        $headers = $this->headers();

        if ($this->cookies !== []) {
            $pairs = [];

            foreach ($this->cookies as $name => $value) {
                $pairs[] = $name.'='.$value;
            }

            $headers['Cookie'] = implode('; ', $pairs);
        }

        if (isset($this->cookies['JSESSIONID'])) {
            $headers['csrf-token'] = $this->cookies['JSESSIONID'];
        }

        return $headers;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<int, string>
     */
    private function keywords(array $settings): array
    {
        $keywords = $this->stringList($settings['keywords'] ?? config('linkedin.keywords'));

        return $keywords === [] ? [''] : $keywords;
    }

    /**
     * @return array<int, string>
     */
    private function stringList(mixed $value): array
    {
        if (is_string($value)) {
            $parts = array_map('trim', explode(',', $value));

            return array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));
        }

        if (is_array($value)) {
            $list = [];

            foreach ($value as $item) {
                if (is_string($item) && trim($item) !== '') {
                    $list[] = trim($item);
                }
            }

            return $list;
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function searchUrl(string $keyword, string $location, int $start, array $settings): string
    {
        $query = array_filter([
            'keywords' => $keyword !== '' ? $keyword : null,
            'location' => $location !== '' ? $location : null,
            'start' => $start > 0 ? (string) $start : null,
            'geoId' => $this->stringSetting($settings, 'geo_id'),
            'distance' => $this->stringSetting($settings, 'distance'),
            'f_TPR' => $this->stringSetting($settings, 'posted_within'),
            'f_WT' => $this->workplaceFilter($settings),
            'f_AL' => $this->easyApplyOnly($settings) ? 'true' : null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        $base = (string) config('linkedin.base_url');

        if ($query === []) {
            return $base;
        }

        $glue = str_contains($base, '?') ? '&' : '?';

        return $base.$glue.http_build_query($query);
    }

    /**
     * Maps the friendly workplace setting to LinkedIn's `f_WT` codes:
     * 1 = on-site, 2 = remote, 3 = hybrid.
     *
     * @param  array<string, mixed>  $settings
     */
    private function workplaceFilter(array $settings): ?string
    {
        $values = $this->stringList($settings['workplace'] ?? config('linkedin.workplace'));

        if ($values === [] && $this->boolSetting($settings, 'remote_only', false)) {
            $values = ['remote'];
        }

        $codes = [];

        foreach ($values as $value) {
            $code = self::WORKPLACE_CODES[strtolower($value)] ?? null;

            if ($code !== null) {
                $codes[$code] = $code;
            }
        }

        return $codes === [] ? null : implode(',', array_values($codes));
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function easyApplyOnly(array $settings): bool
    {
        return $this->boolSetting($settings, 'easy_apply_only', (bool) config('linkedin.easy_apply_only'));
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function boolSetting(array $settings, string $key, bool $default): bool
    {
        $value = $settings[$key] ?? null;

        if ($value === null) {
            return $default;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_string($value)) {
            return filter_var($value, FILTER_VALIDATE_BOOL);
        }

        if (is_int($value)) {
            return $value !== 0;
        }

        return $default;
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function intSetting(array $settings, string $key, int $default, int $min, int $max): int
    {
        $value = $settings[$key] ?? null;
        $int = is_numeric($value) ? (int) $value : $default;

        return max($min, min($max, $int));
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function stringSetting(array $settings, string $key): ?string
    {
        $value = $settings[$key] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return [
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.9',
            'Referer' => 'https://www.linkedin.com/jobs/search/',
            'User-Agent' => (string) config('linkedin.user_agent'),
        ];
    }
}
