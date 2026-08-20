<?php

declare(strict_types=1);

use App\Domain\Cases\Entities\OperationalCase;
use App\Domain\Cases\Enums\CasePriority;
use App\Domain\Cases\Exceptions\CaseNotFound;
use App\Domain\Cases\ValueObjects\CaseId;
use App\Domain\Shared\UserId;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Infrastructure\Persistence\Eloquent\UserRecord;
use App\Infrastructure\Persistence\Repositories\EloquentCaseRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

it('round trips a case through the eloquent repository', function () {
    $creator = UserRecord::factory()->manager()->create();

    $case = OperationalCase::create(
        CaseId::fromString((string) Str::uuid()),
        'Duplicate charge on invoice 4471',
        'Customer was billed twice for the same subscription cycle.',
        CasePriority::High,
        UserId::fromString($creator->id),
        CarbonImmutable::parse('2026-01-01 10:00:00'),
    );

    $repository = app(EloquentCaseRepository::class);
    $repository->save($case);

    expect(CaseRecord::query()->count())->toBe(1);

    $loaded = $repository->get($case->id());

    expect($loaded->title())->toBe($case->title())
        ->and($loaded->status())->toBe($case->status())
        ->and($loaded->priority())->toBe($case->priority())
        ->and($loaded->createdBy()->equals($case->createdBy()))->toBeTrue();
});

it('persists state changes made to an already saved case', function () {
    $creator = UserRecord::factory()->manager()->create();
    $agent = UserRecord::factory()->agent()->create();

    $case = OperationalCase::create(
        CaseId::fromString((string) Str::uuid()),
        'Title',
        'Description',
        CasePriority::Normal,
        UserId::fromString($creator->id),
        CarbonImmutable::now(),
    );

    $repository = app(EloquentCaseRepository::class);
    $repository->save($case);

    $case->assignTo(UserId::fromString($agent->id), UserId::fromString($creator->id), CarbonImmutable::now());
    $repository->save($case);

    $reloaded = $repository->get($case->id());

    expect($reloaded->assigneeId()->equals(UserId::fromString($agent->id)))->toBeTrue();
});

it('throws when a case cannot be found', function () {
    $repository = app(EloquentCaseRepository::class);

    $repository->get(CaseId::fromString((string) Str::uuid()));
})->throws(CaseNotFound::class);
