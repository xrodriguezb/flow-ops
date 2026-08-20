<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\UserRecord;
use Illuminate\Support\Facades\Hash;

it('logs in a user with valid credentials', function () {
    $user = UserRecord::factory()->agent()->create([
        'email' => 'agent@flowops.test',
        'password' => Hash::make('correct-password'),
    ]);

    $response = $this->postJson('/login', [
        'email' => 'agent@flowops.test',
        'password' => 'correct-password',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.role', 'agent');

    $this->assertAuthenticatedAs($user);
});

it('rejects invalid credentials', function () {
    UserRecord::factory()->agent()->create([
        'email' => 'agent@flowops.test',
        'password' => Hash::make('correct-password'),
    ]);

    $response = $this->postJson('/login', [
        'email' => 'agent@flowops.test',
        'password' => 'wrong-password',
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors('email', 'error.details');
    $this->assertGuest();
});

it('requires an email and password', function () {
    $response = $this->postJson('/login', []);

    $response->assertUnprocessable()->assertJsonValidationErrors(['email', 'password'], 'error.details');
});

it('logs out an authenticated user', function () {
    $user = UserRecord::factory()->agent()->create();

    $response = $this->actingAs($user)->postJson('/logout');

    $response->assertNoContent();
    $this->assertGuest('web');
});

it('returns the current authenticated user', function () {
    $user = UserRecord::factory()->manager()->create();

    $response = $this->actingAs($user)->getJson('/api/v1/me');

    $response->assertOk()->assertJsonPath('data.email', $user->email);
});

it('rejects unauthenticated access to the current user endpoint', function () {
    $response = $this->getJson('/api/v1/me');

    $response->assertUnauthorized();
});
