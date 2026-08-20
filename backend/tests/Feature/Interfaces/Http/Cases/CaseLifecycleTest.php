<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\UserRecord;

it('walks a case through its full lifecycle', function () {
    $manager = UserRecord::factory()->manager()->create();
    $agent = UserRecord::factory()->agent()->create();

    $created = $this->actingAs($manager)->postJson('/api/v1/cases', [
        'title' => 'Customer charged twice for the same order',
        'description' => 'Stripe shows two successful charges for order 8823.',
        'priority' => 'high',
    ])->assertCreated()->json('data');

    expect($created['status'])->toBe('pending_review');
    $caseId = $created['id'];

    $this->actingAs($manager)
        ->postJson("/api/v1/cases/{$caseId}/assign", ['agent_id' => $agent->id])
        ->assertOk()
        ->assertJsonPath('data.status', 'assigned')
        ->assertJsonPath('data.assignee.id', $agent->id);

    $this->actingAs($agent)
        ->postJson("/api/v1/cases/{$caseId}/start")
        ->assertOk()
        ->assertJsonPath('data.status', 'in_progress');

    $this->actingAs($agent)
        ->postJson("/api/v1/cases/{$caseId}/comments", ['body' => 'Investigating with the payments provider.'])
        ->assertCreated()
        ->assertJsonPath('data.body', 'Investigating with the payments provider.');

    $this->actingAs($agent)
        ->postJson("/api/v1/cases/{$caseId}/resolve", ['resolution' => 'Refunded the duplicate charge.'])
        ->assertOk()
        ->assertJsonPath('data.status', 'resolved');

    $this->actingAs($manager)
        ->postJson("/api/v1/cases/{$caseId}/close")
        ->assertOk()
        ->assertJsonPath('data.status', 'closed');

    $activity = $this->actingAs($manager)
        ->getJson("/api/v1/cases/{$caseId}/activity")
        ->assertOk()
        ->json('data');

    $types = array_column($activity, 'type');
    expect($types)->toContain('case.created', 'case.assigned', 'case.started', 'case.comment_added', 'case.resolved', 'case.closed');
});

it('escalates and reopens a case through separate workflow actions', function () {
    $manager = UserRecord::factory()->manager()->create();
    $agent = UserRecord::factory()->agent()->create();

    $caseId = $this->actingAs($manager)->postJson('/api/v1/cases', [
        'title' => 'Payout stuck in processing',
        'description' => 'Payout has been in the processing state for four days.',
        'priority' => 'normal',
    ])->json('data.id');

    $this->actingAs($manager)->postJson("/api/v1/cases/{$caseId}/assign", ['agent_id' => $agent->id]);
    $this->actingAs($agent)->postJson("/api/v1/cases/{$caseId}/start");

    $this->actingAs($manager)
        ->postJson("/api/v1/cases/{$caseId}/escalate", ['reason' => 'Needs payments engineering to inspect the ledger.'])
        ->assertOk()
        ->assertJsonPath('data.status', 'escalated');

    $this->actingAs($agent)
        ->postJson("/api/v1/cases/{$caseId}/start")
        ->assertOk()
        ->assertJsonPath('data.status', 'in_progress');

    $this->actingAs($agent)->postJson("/api/v1/cases/{$caseId}/resolve", ['resolution' => 'Payout released manually.']);

    $this->actingAs($manager)
        ->postJson("/api/v1/cases/{$caseId}/reopen", ['reason' => 'Customer says funds never arrived.'])
        ->assertOk()
        ->assertJsonPath('data.status', 'reopened');
});

it('rejects an invalid transition with a domain error code', function () {
    $manager = UserRecord::factory()->manager()->create();

    $caseId = $this->actingAs($manager)->postJson('/api/v1/cases', [
        'title' => 'Title',
        'description' => 'Description long enough to pass validation.',
        'priority' => 'low',
    ])->json('data.id');

    $response = $this->actingAs($manager)->postJson("/api/v1/cases/{$caseId}/resolve", [
        'resolution' => 'Attempting to resolve before the case has started.',
    ]);

    $response->assertUnprocessable()
        ->assertJsonPath('error.code', 'INVALID_CASE_TRANSITION');
});

it('returns a not found error for a missing case', function () {
    $manager = UserRecord::factory()->manager()->create();

    $response = $this->actingAs($manager)->getJson('/api/v1/cases/00000000-0000-0000-0000-000000000000');

    $response->assertNotFound();
});

it('validates case creation input', function () {
    $manager = UserRecord::factory()->manager()->create();

    $response = $this->actingAs($manager)->postJson('/api/v1/cases', []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'description', 'priority'], 'error.details');
});

it('filters and paginates the case list', function () {
    $manager = UserRecord::factory()->manager()->create();

    $this->actingAs($manager)->postJson('/api/v1/cases', [
        'title' => 'Low priority case',
        'description' => 'Description long enough to pass validation.',
        'priority' => 'low',
    ]);
    $this->actingAs($manager)->postJson('/api/v1/cases', [
        'title' => 'Critical priority case',
        'description' => 'Description long enough to pass validation.',
        'priority' => 'critical',
    ]);

    $response = $this->actingAs($manager)->getJson('/api/v1/cases?priority=critical');

    $response->assertOk();
    $titles = array_column($response->json('data'), 'title');
    expect($titles)->toBe(['Critical priority case']);
});
