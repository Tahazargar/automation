<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Crawler\Enums\CrawlRunStatus;
use App\Modules\Crawler\Enums\CrawlTrigger;
use App\Modules\Crawler\Jobs\RunCrawlServiceJob;
use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\Crawler\Models\CrawlRunLog;
use App\Modules\Services\Models\CrawlService;
use App\Modules\Services\Registry\CrawlServiceRegistry;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Crawler\DummyCrawlService;

/**
 * @param  array<string, mixed>  $attributes
 */
function makeApiRun(array $attributes = []): CrawlRun
{
    return CrawlRun::query()->create(array_merge([
        'service_key' => 'alpha',
        'service_name' => 'Alpha',
        'trigger' => CrawlTrigger::Manual,
        'driver' => 'http',
        'status' => CrawlRunStatus::Completed,
    ], $attributes));
}

it('requires authentication for the crawler endpoints', function (): void {
    $this->getJson('/api/v1/services')->assertUnauthorized();
    $this->getJson('/api/v1/runs')->assertUnauthorized();
});

it('lists crawl services', function (): void {
    $user = User::factory()->create();
    CrawlService::query()->create(['key' => 'alpha', 'name' => 'Alpha', 'driver' => 'http']);

    $this->actingAs($user)->getJson('/api/v1/services')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.0.key', 'alpha');
});

it('queues a manual run', function (): void {
    Queue::fake();
    $user = User::factory()->create();
    CrawlService::query()->create(['key' => 'alpha', 'name' => 'Alpha', 'driver' => 'http']);
    app(CrawlServiceRegistry::class)->register(new DummyCrawlService('alpha', 'Alpha'));

    $this->actingAs($user)->postJson('/api/v1/services/alpha/runs')
        ->assertStatus(202)
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.service_key', 'alpha');

    Queue::assertPushed(RunCrawlServiceJob::class);
});

it('returns a conflict when a run is already active', function (): void {
    Queue::fake();
    $user = User::factory()->create();
    CrawlService::query()->create(['key' => 'alpha', 'name' => 'Alpha', 'driver' => 'http']);
    app(CrawlServiceRegistry::class)->register(new DummyCrawlService('alpha', 'Alpha'));
    makeApiRun(['status' => CrawlRunStatus::Running]);

    $this->actingAs($user)->postJson('/api/v1/services/alpha/runs')
        ->assertStatus(409)
        ->assertJsonPath('code', 'CONFLICT');
});

it('filters and paginates runs', function (): void {
    $user = User::factory()->create();
    makeApiRun(['service_key' => 'alpha', 'status' => CrawlRunStatus::Completed]);
    makeApiRun(['service_key' => 'beta', 'service_name' => 'Beta', 'status' => CrawlRunStatus::Failed]);

    $this->actingAs($user)->getJson('/api/v1/runs?service=alpha&status=completed&per_page=10')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.service_key', 'alpha');
});

it('validates the status filter', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/v1/runs?status=bogus')
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR');
});

it('shows a single run', function (): void {
    $user = User::factory()->create();
    $run = makeApiRun();

    $this->actingAs($user)->getJson("/api/v1/runs/{$run->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $run->id)
        ->assertJsonPath('data.status', 'completed');
});

it('lists run logs newest first', function (): void {
    $user = User::factory()->create();
    $run = makeApiRun();

    CrawlRunLog::query()->create([
        'crawl_run_id' => $run->id,
        'level' => 'info',
        'message' => 'first',
        'context' => [],
        'created_at' => now()->subMinute(),
    ]);
    CrawlRunLog::query()->create([
        'crawl_run_id' => $run->id,
        'level' => 'error',
        'message' => 'second',
        'context' => ['x' => 1],
        'created_at' => now(),
    ]);

    $this->actingAs($user)->getJson("/api/v1/runs/{$run->id}/logs")
        ->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.message', 'second');
});
