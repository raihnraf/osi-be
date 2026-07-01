<?php

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

it('logs in with valid credentials', function (): void {
    $user = User::factory()->create([
        'email' => 'hr@example.com',
        'role' => 'hr',
        'password' => 'password',
    ]);

    $response = $this
        ->withServerVariables(['REMOTE_ADDR' => '10.10.0.10'])
        ->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

    $response
        ->assertOk()
        ->assertJsonPath('message', 'Login successful')
        ->assertJsonStructure([
            'data' => [
                'token',
                'token_type',
                'expires_at',
                'user' => ['id', 'name', 'email', 'role'],
            ],
        ])
        ->assertJsonPath('data.user.role', 'hr');

    expect(PersonalAccessToken::query()->where('tokenable_id', $user->id)->first()?->expires_at)->not->toBeNull();
});

it('returns the authenticated user profile including role', function (): void {
    $user = User::factory()->viewer()->create();

    $this->actingAs($user, 'sanctum');

    $this->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('message', 'Authenticated user fetched successfully')
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.role', 'viewer');
});

it('rejects unauthenticated access to the me endpoint', function (): void {
    $this->getJson('/api/me')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});

it('rejects unauthenticated access to all other protected endpoints', function (string $method, string $uri): void {
    $this->json($method, $uri)->assertUnauthorized();
})->with([
    ['POST', '/api/logout'],
    ['GET', '/api/employees'],
    ['POST', '/api/employees'],
    ['GET', '/api/employees/export'],
    ['GET', '/api/employees/99999999-9999-9999-9999-999999999999'],
    ['PUT', '/api/employees/99999999-9999-9999-9999-999999999999'],
    ['DELETE', '/api/employees/99999999-9999-9999-9999-999999999999'],
    ['GET', '/api/departments'],
    ['POST', '/api/departments'],
    ['GET', '/api/departments/99999999-9999-9999-9999-999999999999'],
    ['PUT', '/api/departments/99999999-9999-9999-9999-999999999999'],
    ['DELETE', '/api/departments/99999999-9999-9999-9999-999999999999'],
]);

it('rate limits login requests after 6 attempts', function (): void {
    // Enable rate limiting for this test (it is disabled by default in testing environment)
    // Note: Laravel provides a way to interact with the RateLimiter or we can just expect it.
    // In Laravel 11, the throttle middleware uses the RateLimiter facade or Cache.
    $user = User::factory()->create([
        'email' => 'login-rate-limit@example.com',
        'password' => 'password',
    ]);

    for ($i = 0; $i < 6; $i++) {
        $this
            ->withServerVariables(['REMOTE_ADDR' => '10.10.0.20'])
            ->postJson('/api/login', [
                'email' => 'login-rate-limit@example.com',
                'password' => 'password',
            ])->assertOk();
    }

    $this
        ->withServerVariables(['REMOTE_ADDR' => '10.10.0.20'])
        ->postJson('/api/login', [
            'email' => 'login-rate-limit@example.com',
            'password' => 'password',
        ])->assertStatus(429);
});

it('returns a validation error payload for invalid credentials', function (): void {
    User::factory()->create([
        'email' => 'hr@example.com',
        'password' => 'password',
    ]);

    $this
        ->withServerVariables(['REMOTE_ADDR' => '10.10.0.30'])
        ->postJson('/api/login', [
            'email' => 'hr@example.com',
            'password' => 'wrong-password',
        ])
        ->assertStatus(422)
        ->assertJsonPath('message', 'The provided credentials are incorrect.')
        ->assertJsonPath('errors.email.0', 'The provided credentials are incorrect.');
});

it('rejects expired api tokens', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('expired-token', ['*'], now()->subMinute())->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson('/api/me')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});
