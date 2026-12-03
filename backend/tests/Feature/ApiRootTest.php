<?php

declare(strict_types=1);

it('exposes the API root envelope', function (): void {
    $this->getJson('/api/v1')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.version', 'v1')
        ->assertJsonStructure(['success', 'message', 'data' => ['name', 'version', 'environment']]);
});

it('renders unknown api routes as a json error envelope', function (): void {
    $this->getJson('/api/v1/does-not-exist')
        ->assertNotFound()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'NOT_FOUND');
});
