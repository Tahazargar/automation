<?php

declare(strict_types=1);

namespace App\Modules\Exports\Services;

use App\Modules\Crawler\Models\CrawlItem;
use App\Modules\Crawler\Repositories\CrawlItemFilter;
use App\Modules\Exports\Enums\ExportFormat;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use RuntimeException;

/**
 * Streams crawl items to a CSV or XLSX file without loading them all in memory.
 */
final class ResultExporter
{
    /** @var list<string> */
    private const HEADER = [
        'service_key',
        'unique_key',
        'source_url',
        'first_seen_at',
        'last_seen_at',
        'payload',
    ];

    public function __construct(private readonly CrawlItemFilter $filter) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function export(ExportFormat $format, array $filters, string $absolutePath): int
    {
        $query = CrawlItem::query()->orderBy('id');
        $this->filter->apply(
            $query,
            $this->stringFilter($filters, 'service'),
            $this->stringFilter($filters, 'q'),
        );

        return match ($format) {
            ExportFormat::Csv => $this->writeCsv($query, $absolutePath),
            ExportFormat::Xlsx => $this->writeXlsx($query, $absolutePath),
        };
    }

    /**
     * @param  Builder<CrawlItem>  $query
     */
    private function writeCsv(Builder $query, string $path): int
    {
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException("Unable to open export file [{$path}].");
        }

        fputcsv($handle, self::HEADER);
        $count = 0;

        $query->chunkById(500, function ($items) use ($handle, &$count): void {
            foreach ($items as $item) {
                fputcsv($handle, $this->row($item));
                $count++;
            }
        });

        fclose($handle);

        return $count;
    }

    /**
     * @param  Builder<CrawlItem>  $query
     */
    private function writeXlsx(Builder $query, string $path): int
    {
        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(self::HEADER));
        $count = 0;

        $query->chunkById(500, function ($items) use ($writer, &$count): void {
            foreach ($items as $item) {
                $writer->addRow(Row::fromValues($this->row($item)));
                $count++;
            }
        });

        $writer->close();

        return $count;
    }

    /**
     * @return list<string|null>
     */
    private function row(CrawlItem $item): array
    {
        return [
            $item->service_key,
            $item->unique_key,
            $item->source_url,
            $item->first_seen_at?->toIso8601String(),
            $item->last_seen_at?->toIso8601String(),
            json_encode($item->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function stringFilter(array $filters, string $key): ?string
    {
        $value = $filters[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
