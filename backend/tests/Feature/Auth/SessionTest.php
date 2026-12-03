<?php

declare(strict_types=1);

use App\Models\User;

it('returns the authenticated user', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.id', $user->id);
});

it('rejects guests with an unauthenticated envelope', function (): void {
    $this->getJson('/api/v1/auth/me')
        ->assertUnauthorized()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('logs the user out and invalidates the session', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withHeaders(spaHeaders())
        ->postJson('/api/v1/auth/logout')
        ->assertOk()
        ->assertJsonPath('success', true);

    // Sanctum's request guard caches the user for the request, so assert
    // against the session guard that actually owns the login state.
    $this->assertGuest('web');
});
