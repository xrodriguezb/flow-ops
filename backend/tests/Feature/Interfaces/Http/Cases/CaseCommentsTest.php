<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\UserRecord;

it('lists comments in chronological order', function () {
    $manager = UserRecord::factory()->manager()->create();

    $caseId = $this->actingAs($manager)->postJson('/api/v1/cases', [
        'title' => 'Title',
        'description' => 'Description long enough to pass validation.',
        'priority' => 'normal',
    ])->json('data.id');

    $this->actingAs($manager)->postJson("/api/v1/cases/{$caseId}/comments", ['body' => 'First comment.']);
    $this->actingAs($manager)->postJson("/api/v1/cases/{$caseId}/comments", ['body' => 'Second comment.']);

    $response = $this->actingAs($manager)->getJson("/api/v1/cases/{$caseId}/comments");

    $response->assertOk();
    expect(array_column($response->json('data'), 'body'))->toBe(['First comment.', 'Second comment.']);
});
