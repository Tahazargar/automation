<?php

declare(strict_types=1);

use App\Modules\Crawler\Models\CrawlItem;
use App\Modules\Exports\Enums\ExportFormat;
use App\Modules\Exports\Services\ResultExporter;
use Illuminate\Support\Facades\Storage;

/**
 * @param  array<string, mixed>  $attributes
 */
function makeExportItem(array $attributes = []): CrawlItem
{
    return CrawlItem::query()->create(array_merge([
        'service_key' => 'alpha',
        'unique_key' => 'item-1',
        'payload' => ['title' => 'Hello', 'city' => 'Tehran'],
        'source_url' => 'https://example.com/1',
        'first_seen_at' => now(),
        'last_seen_at' => now(),
    ], $attributes));
}

it('writes crawl items to a csv file', function (): void {
    Storage::fake('local');
    makeExportItem(['unique_key' => 'a-1']);
    makeExportItem(['unique_key' => 'b-1', 'service_key' => 'beta']);

    $disk = Storage::disk('local');
    $disk->makeDirectory('exports');
    $path = $disk->path('exports/out.csv');

    $rows = app(ResultExporter::class)->export(ExportFormat::Csv, [], $path);

    expect($rows)->toBe(2)
        ->and($disk->exists('exports/out.csv'))->toBeTrue();

    $content = $disk->get('exports/out.csv');

    expect($content)
        ->toContain('unique_key')
        ->toContain('a-1')
        ->toContain('b-1')
        ->toContain('Tehran');
});

it('writes crawl items to an xlsx file', function (): void {
    Storage::fake('local');
    makeExportItem(['unique_key' => 'a-1']);
    makeExportItem(['unique_key' => 'b-1']);

    $disk = Storage::disk('local');
    $disk->makeDirectory('exports');
    $path = $disk->path('exports/out.xlsx');

    $rows = app(ResultExporter::class)->export(ExportFormat::Xlsx, [], $path);

    expect($rows)->toBe(2)
        ->and($disk->exists('exports/out.xlsx'))->toBeTrue()
        ->and($disk->size('exports/out.xlsx'))->toBeGreaterThan(0);
});

it('applies service filters when exporting', function (): void {
    Storage::fake('local');
    makeExportItem(['service_key' => 'alpha', 'unique_key' => 'a-1']);
    makeExportItem(['service_key' => 'beta', 'unique_key' => 'b-1']);

    $disk = Storage::disk('local');
    $disk->makeDirectory('exports');
    $path = $disk->path('exports/filtered.csv');

    $rows = app(ResultExporter::class)->export(ExportFormat::Csv, ['service' => 'alpha'], $path);

    expect($rows)->toBe(1);
    expect($disk->get('exports/filtered.csv'))->toContain('a-1')->not->toContain('b-1');
});
