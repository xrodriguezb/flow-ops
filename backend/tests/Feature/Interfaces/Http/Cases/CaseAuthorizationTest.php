<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\UserRecord;

it('forbids an agent from assigning a case', function () {
    $manager = UserRecord::factory()->manager()->create();
    $agent = UserRecord::factory()->agent()->create();
    $otherAgent = UserRecord::factory()->agent()->create();

    $caseId = $this->actingAs($manager)->postJson('/api/v1/cases', [
        'title' => 'Title',
        'description' => 'Description long enough to pass validation.',
        'priority' => 'normal',
    ])->json('data.id');

    $response = $this->actingAs($agent)->postJson("/api/v1/cases/{$caseId}/assign", [
        'agent_id' => $otherAgent->id,
    ]);

    $response->assertForbidden();
});

it('forbids an agent from starting a case assigned to someone else', function () {
    $manager = UserRecord::factory()->manager()->create();
    $agent = UserRecord::factory()->agent()->create();
    $otherAgent = UserRecord::factory()->agent()->create();

    $caseId = $this->actingAs($manager)->postJson('/api/v1/cases', [
        'title' => 'Title',
        'description' => 'Description long enough to pass validation.',
        'priority' => 'normal',
    ])->json('data.id');

    $this->actingAs($manager)->postJson("/api/v1/cases/{$caseId}/assign", ['agent_id' => $agent->id]);

    $response = $this->actingAs($otherAgent)->postJson("/api/v1/cases/{$caseId}/start");

    $response->assertForbidden();
});

it('forbids an agent from viewing a case that is not assigned to them', function () {
    $manager = UserRecord::factory()->manager()->create();
    $agent = UserRecord::factory()->agent()->create();

    $caseId = $this->actingAs($manager)->postJson('/api/v1/cases', [
        'title' => 'Title',
        'description' => 'Description long enough to pass validation.',
        'priority' => 'normal',
    ])->json('data.id');

    $response = $this->actingAs($agent)->getJson("/api/v1/cases/{$caseId}");

    $response->assertForbidden();
});

it('allows an agent to view a case assigned to them', function () {
    $manager = UserRecord::factory()->manager()->create();
    $agent = UserRecord::factory()->agent()->create();

    $caseId = $this->actingAs($manager)->postJson('/api/v1/cases', [
        'title' => 'Title',
        'description' => 'Description long enough to pass validation.',
        'priority' => 'normal',
    ])->json('data.id');

    $this->actingAs($manager)->postJson("/api/v1/cases/{$caseId}/assign", ['agent_id' => $agent->id]);

    $response = $this->actingAs($agent)->getJson("/api/v1/cases/{$caseId}");

    $response->assertOk();
});

it('forbids an agent from escalating a case', function () {
    $manager = UserRecord::factory()->manager()->create();
    $agent = UserRecord::factory()->agent()->create();

    $caseId = $this->actingAs($manager)->postJson('/api/v1/cases', [
        'title' => 'Title',
        'description' => 'Description long enough to pass validation.',
        'priority' => 'normal',
    ])->json('data.id');

    $this->actingAs($manager)->postJson("/api/v1/cases/{$caseId}/assign", ['agent_id' => $agent->id]);
    $this->actingAs($agent)->postJson("/api/v1/cases/{$caseId}/start");

    $response = $this->actingAs($agent)->postJson("/api/v1/cases/{$caseId}/escalate", [
        'reason' => 'Trying to escalate without manager permissions.',
    ]);

    $response->assertForbidden();
});
