<?php

declare(strict_types=1);

use App\Models\User;

it('logs a user in with valid credentials', function (): void {
    $user = User::factory()->create([
        'email' => 'grace@example.com',
        'password' => 'password123',
    ]);

    $this->withHeaders(spaHeaders())->postJson('/api/v1/auth/login', [
        'email' => 'grace@example.com',
        'password' => 'password123',
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.id', $user->id);

    $this->assertAuthenticatedAs($user);
});

it('rejects invalid credentials with a validation envelope', function (): void {
    User::factory()->create([
        'email' => 'grace@example.com',
        'password' => 'password123',
    ]);

    $this->withHeaders(spaHeaders())->postJson('/api/v1/auth/login', [
        'email' => 'grace@example.com',
        'password' => 'wrong-password',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors('email');
});

it('throttles repeated login attempts', function (): void {
    foreach (range(1, 5) as $attempt) {
        $this->withHeaders(spaHeaders())->postJson('/api/v1/auth/login', [
            'email' => 'nobody@example.com',
            'password' => 'wrong-password',
        ]);
    }

    $this->withHeaders(spaHeaders())->postJson('/api/v1/auth/login', [
        'email' => 'nobody@example.com',
        'password' => 'wrong-password',
    ])
        ->assertTooManyRequests()
        ->assertJsonPath('code', 'TOO_MANY_REQUESTS');
});
