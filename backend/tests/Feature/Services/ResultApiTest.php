<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Crawler\Models\CrawlItem;

/**
 * @param  array<string, mixed>  $attributes
 */
function makeResultItem(array $attributes = []): CrawlItem
{
    return CrawlItem::query()->create(array_merge([
        'service_key' => 'alpha',
        'unique_key' => 'item-1',
        'payload' => ['title' => 'Hello'],
        'source_url' => 'https://example.com/1',
        'first_seen_at' => now(),
        'last_seen_at' => now(),
    ], $attributes));
}

it('requires authentication for results', function (): void {
    $this->getJson('/api/v1/results')->assertUnauthorized();
});

it('lists results newest first', function (): void {
    $user = User::factory()->create();
    makeResultItem(['unique_key' => 'old']);
    makeResultItem(['unique_key' => 'new']);

    $this->actingAs($user)->getJson('/api/v1/results')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.unique_key', 'new')
        ->assertJsonPath('data.0.payload.title', 'Hello');
});

it('filters results by service and search term', function (): void {
    $user = User::factory()->create();
    makeResultItem(['service_key' => 'alpha', 'unique_key' => 'a-1', 'source_url' => 'https://a.example.com/1']);
    makeResultItem(['service_key' => 'beta', 'unique_key' => 'b-1', 'source_url' => 'https://b.example.com/1']);

    $this->actingAs($user)->getJson('/api/v1/results?service=alpha')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.service_key', 'alpha');

    $this->actingAs($user)->getJson('/api/v1/results?q=b.example')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.unique_key', 'b-1');
});

it('paginates results', function (): void {
    $user = User::factory()->create();
    foreach (range(1, 5) as $index) {
        makeResultItem(['unique_key' => 'item-'.$index]);
    }

    $this->actingAs($user)->getJson('/api/v1/results?per_page=2&page=2')
        ->assertOk()
        ->assertJsonPath('meta.total', 5)
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonCount(2, 'data');
});

it('shows a single result', function (): void {
    $user = User::factory()->create();
    $item = makeResultItem();

    $this->actingAs($user)->getJson("/api/v1/results/{$item->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $item->id)
        ->assertJsonPath('data.unique_key', 'item-1');
});

it('returns 404 for a missing result', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/v1/results/999')
        ->assertNotFound()
        ->assertJsonPath('code', 'NOT_FOUND');
});
