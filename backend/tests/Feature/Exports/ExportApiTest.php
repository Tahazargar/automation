<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Crawler\Models\CrawlItem;
use App\Modules\Exports\Enums\ExportFormat;
use App\Modules\Exports\Enums\ExportStatus;
use App\Modules\Exports\Jobs\GenerateExportJob;
use App\Modules\Exports\Models\Export;
use App\Modules\Exports\Services\ResultExporter;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/**
 * @param  array<string, mixed>  $attributes
 */
function makeExportRow(array $attributes = []): Export
{
    return Export::query()->create(array_merge([
        'format' => ExportFormat::Csv,
        'status' => ExportStatus::Pending,
        'filters' => [],
        'rows_count' => 0,
    ], $attributes));
}

it('requires authentication for exports', function (): void {
    $this->getJson('/api/v1/exports')->assertUnauthorized();
    $this->postJson('/api/v1/exports', ['format' => 'csv'])->assertUnauthorized();
});

it('queues an export', function (): void {
    Queue::fake();
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/api/v1/exports', ['format' => 'csv', 'service' => 'alpha'])
        ->assertStatus(202)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.format', 'csv');

    Queue::assertPushed(GenerateExportJob::class);

    $export = Export::query()->firstOrFail();
    expect($export->user_id)->toBe($user->id)
        ->and($export->filters)->toBe(['service' => 'alpha']);
});

it('rejects an invalid export format', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/api/v1/exports', ['format' => 'pdf'])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR');
});

it('lists only the current user exports', function (): void {
    $user = User::factory()->create();
    $other = User::factory()->create();
    makeExportRow(['user_id' => $user->id]);
    makeExportRow(['user_id' => $other->id]);

    $this->actingAs($user)->getJson('/api/v1/exports')
        ->assertOk()
        ->assertJsonPath('meta.total', 1);
});

it('shows a single export and hides others', function (): void {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $mine = makeExportRow(['user_id' => $user->id]);
    $theirs = makeExportRow(['user_id' => $other->id]);

    $this->actingAs($user)->getJson("/api/v1/exports/{$mine->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $mine->id);

    $this->actingAs($user)->getJson("/api/v1/exports/{$theirs->id}")
        ->assertNotFound();
});

it('downloads a completed export', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    Storage::disk('local')->put('exports/ready.csv', "unique_key\nx\n");

    $export = makeExportRow([
        'user_id' => $user->id,
        'status' => ExportStatus::Completed,
        'file_path' => 'exports/ready.csv',
        'file_name' => 'results.csv',
    ]);

    $this->actingAs($user)->get("/api/v1/exports/{$export->id}/download")
        ->assertOk()
        ->assertDownload('results.csv');
});

it('refuses to download a pending export', function (): void {
    $user = User::factory()->create();
    $export = makeExportRow(['user_id' => $user->id]);

    $this->actingAs($user)->getJson("/api/v1/exports/{$export->id}/download")
        ->assertStatus(409)
        ->assertJsonPath('code', 'CONFLICT');
});

it('generates the export file when the job runs', function (): void {
    Storage::fake('local');
    CrawlItem::query()->create([
        'service_key' => 'alpha',
        'unique_key' => 'a-1',
        'payload' => ['title' => 'Hello'],
        'source_url' => 'https://example.com/1',
        'first_seen_at' => now(),
        'last_seen_at' => now(),
    ]);

    $export = makeExportRow(['format' => ExportFormat::Csv]);

    (new GenerateExportJob($export->id))->handle(app(ResultExporter::class));

    $export->refresh();

    expect($export->status)->toBe(ExportStatus::Completed)
        ->and($export->rows_count)->toBe(1)
        ->and($export->file_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists((string) $export->file_path))->toBeTrue();
});
