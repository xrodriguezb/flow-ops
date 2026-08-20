<?php

declare(strict_types=1);

use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Events\CaseCreated;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use App\Infrastructure\Messaging\EloquentCaseEventPublisher;
use App\Infrastructure\Persistence\Eloquent\CaseActivityRecord;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Infrastructure\Persistence\Eloquent\OutboxMessageRecord;
use App\Infrastructure\Persistence\Eloquent\UserRecord;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

it('writes an activity entry and an outbox message for a recorded event', function () {
    $user = UserRecord::factory()->manager()->create();
    $now = CarbonImmutable::parse('2026-01-01 09:00:00');

    $case = CaseRecord::query()->create([
        'id' => (string) Str::uuid(),
        'title' => 'Title',
        'description' => 'Description',
        'status' => 'pending_review',
        'priority' => CasePriority::High->value,
        'created_by' => $user->id,
        'sla_due_at' => $now->addHours(12),
    ]);
    $caseId = CaseId::fromString($case->id);

    $publisher = app(EloquentCaseEventPublisher::class);
    $publisher->publish([
        new CaseCreated($caseId, UserId::fromString($user->id), CasePriority::High, $now),
    ]);

    $activity = CaseActivityRecord::query()->first();
    expect($activity)->not->toBeNull()
        ->and($activity->case_id)->toBe($caseId->toString())
        ->and($activity->type)->toBe('case.created')
        ->and($activity->actor_id)->toBe($user->id);

    $outboxMessage = OutboxMessageRecord::query()->first();
    expect($outboxMessage)->not->toBeNull()
        ->and($outboxMessage->event_type)->toBe('case.created')
        ->and($outboxMessage->aggregate_id)->toBe($caseId->toString())
        ->and($outboxMessage->processed_at)->toBeNull();
});
