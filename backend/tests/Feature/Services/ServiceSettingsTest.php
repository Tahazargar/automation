<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Services\Models\CrawlService;

function makeService(array $attributes = []): CrawlService
{
    return CrawlService::query()->create(array_merge([
        'key' => 'linkedin-jobs',
        'name' => 'LinkedIn Jobs',
        'driver' => 'http',
        'enabled' => true,
        'settings' => ['keywords' => ['php developer'], 'workplace' => 'remote'],
    ], $attributes));
}

it('shows a single service by key', function (): void {
    $user = User::factory()->create();
    makeService();

    $this->actingAs($user)->getJson('/api/v1/services/linkedin-jobs')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.key', 'linkedin-jobs')
        ->assertJsonPath('data.settings.workplace', 'remote');
});

it('updates schedule, enabled and driver', function (): void {
    $user = User::factory()->create();
    makeService();

    $this->actingAs($user)->putJson('/api/v1/services/linkedin-jobs', [
        'enabled' => false,
        'schedule' => '0 */6 * * *',
        'driver' => 'browser',
    ])
        ->assertOk()
        ->assertJsonPath('data.enabled', false)
        ->assertJsonPath('data.schedule', '0 */6 * * *')
        ->assertJsonPath('data.driver', 'browser');

    $service = CrawlService::query()->where('key', 'linkedin-jobs')->firstOrFail();

    expect($service->enabled)->toBeFalse()
        ->and($service->schedule)->toBe('0 */6 * * *')
        ->and($service->driver)->toBe('browser');
});

it('merges settings instead of replacing them', function (): void {
    $user = User::factory()->create();
    makeService();

    $this->actingAs($user)->putJson('/api/v1/services/linkedin-jobs', [
        'settings' => ['easy_apply_only' => true, 'max_details' => 5],
    ])
        ->assertOk()
        ->assertJsonPath('data.settings.workplace', 'remote')
        ->assertJsonPath('data.settings.easy_apply_only', true)
        ->assertJsonPath('data.settings.max_details', 5);
});

it('removes a setting when its value is null', function (): void {
    $user = User::factory()->create();
    makeService();

    $this->actingAs($user)->putJson('/api/v1/services/linkedin-jobs', [
        'settings' => ['workplace' => null],
    ])
        ->assertOk()
        ->assertJsonMissingPath('data.settings.workplace')
        ->assertJsonPath('data.settings.keywords.0', 'php developer');
});

it('rejects an unknown driver', function (): void {
    $user = User::factory()->create();
    makeService();

    $this->actingAs($user)->putJson('/api/v1/services/linkedin-jobs', [
        'driver' => 'telepathy',
    ])->assertUnprocessable();
});

it('requires authentication to update a service', function (): void {
    makeService();

    $this->putJson('/api/v1/services/linkedin-jobs', ['enabled' => false])
        ->assertUnauthorized();
});
