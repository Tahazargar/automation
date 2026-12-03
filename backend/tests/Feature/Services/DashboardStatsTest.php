<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Crawler\Enums\CrawlRunStatus;
use App\Modules\Crawler\Enums\CrawlTrigger;
use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\Services\Models\CrawlService;

/**
 * @param  array<string, mixed>  $attributes
 */
function makeStatsRun(array $attributes = []): CrawlRun
{
    return CrawlRun::query()->create(array_merge([
        'service_key' => 'alpha',
        'service_name' => 'Alpha',
        'trigger' => CrawlTrigger::Manual,
        'driver' => 'http',
        'status' => CrawlRunStatus::Completed,
        'items_new' => 0,
    ], $attributes));
}

it('requires authentication for dashboard stats', function (): void {
    $this->getJson('/api/v1/dashboard/stats')->assertUnauthorized();
});

it('aggregates dashboard statistics', function (): void {
    $user = User::factory()->create();

    CrawlService::query()->create(['key' => 'alpha', 'name' => 'Alpha', 'driver' => 'http', 'enabled' => true]);
    CrawlService::query()->create(['key' => 'beta', 'name' => 'Beta', 'driver' => 'http', 'enabled' => false]);

    makeStatsRun(['status' => CrawlRunStatus::Completed, 'items_new' => 3]);
    makeStatsRun(['status' => CrawlRunStatus::Failed, 'items_new' => 1]);
    makeStatsRun(['status' => CrawlRunStatus::Running, 'items_new' => 0]);
    $yesterday = makeStatsRun(['status' => CrawlRunStatus::Completed, 'items_new' => 2]);
    $yesterday->created_at = now()->subDay();
    $yesterday->save();

    $this->actingAs($user)->getJson('/api/v1/dashboard/stats')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.services_total', 2)
        ->assertJsonPath('data.services_enabled', 1)
        ->assertJsonPath('data.runs_total', 4)
        ->assertJsonPath('data.runs_today', 3)
        ->assertJsonPath('data.active_runs', 1)
        ->assertJsonPath('data.items_new_total', 6)
        ->assertJsonPath('data.success_rate', 66.7);
});

it('returns a null success rate when no run has finished', function (): void {
    $user = User::factory()->create();
    makeStatsRun(['status' => CrawlRunStatus::Pending]);

    $this->actingAs($user)->getJson('/api/v1/dashboard/stats')
        ->assertOk()
        ->assertJsonPath('data.success_rate', null);
});
