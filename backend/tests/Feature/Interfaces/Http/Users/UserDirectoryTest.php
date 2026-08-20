<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\UserRecord;

it('lists agents for a manager building an assignment dropdown', function () {
    $manager = UserRecord::factory()->manager()->create();
    UserRecord::factory()->agent()->count(2)->create();

    $response = $this->actingAs($manager)->getJson('/api/v1/users?role=agent');

    $response->assertOk();
    expect($response->json('data'))->toHaveCount(2);
});

it('forbids an agent from listing users', function () {
    $agent = UserRecord::factory()->agent()->create();

    $response = $this->actingAs($agent)->getJson('/api/v1/users');

    $response->assertForbidden();
});
