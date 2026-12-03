<?php

declare(strict_types=1);

use App\Models\User;

it('registers a user and authenticates the session', function (): void {
    $response = $this->withHeaders(spaHeaders())->postJson('/api/v1/auth/register', [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.email', 'ada@example.com')
        ->assertJsonStructure([
            'success',
            'message',
            'data' => ['id', 'name', 'email', 'created_at'],
        ]);

    expect(User::query()->where('email', 'ada@example.com')->exists())->toBeTrue();
    $this->assertAuthenticated();
});

it('returns the uniform validation error envelope', function (): void {
    $this->withHeaders(spaHeaders())->postJson('/api/v1/auth/register', [
        'name' => '',
        'email' => 'not-an-email',
        'password' => 'short',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonStructure([
            'success',
            'message',
            'code',
            'errors' => ['name', 'email', 'password'],
        ]);
});

it('rejects duplicate email addresses', function (): void {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->withHeaders(spaHeaders())->postJson('/api/v1/auth/register', [
        'name' => 'Ada Lovelace',
        'email' => 'taken@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors('email');
});
