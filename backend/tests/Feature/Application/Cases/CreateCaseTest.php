<?php

declare(strict_types=1);

use App\Application\Cases\Commands\CreateCaseCommand;
use App\Application\Cases\Handlers\CreateCase;
use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Enums\CaseStatus;
use App\Domain\Shared\UserId;
use App\Infrastructure\Persistence\Eloquent\CaseActivityRecord;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Infrastructure\Persistence\Eloquent\OutboxMessageRecord;
use App\Infrastructure\Persistence\Eloquent\UserRecord;

it('creates a case and records its activity and outbox message atomically', function () {
    $manager = UserRecord::factory()->manager()->create();

    $caseId = app(CreateCase::class)->handle(new CreateCaseCommand(
        title: 'Refund not applied to customer wallet',
        description: 'Refund was approved but the balance was never credited back.',
        priority: CasePriority::High,
        createdBy: UserId::fromString($manager->id),
    ));

    $record = CaseRecord::query()->findOrFail($caseId->toString());

    expect($record->status)->toBe(CaseStatus::PendingReview->value)
        ->and($record->priority)->toBe(CasePriority::High->value)
        ->and($record->created_by)->toBe($manager->id);

    expect(CaseActivityRecord::query()->where('case_id', $caseId->toString())->count())->toBe(1);
    expect(OutboxMessageRecord::query()->where('aggregate_id', $caseId->toString())->count())->toBe(1);
});
