<?php

declare(strict_types=1);

use App\Application\Cases\Handlers\DetectSlaBreaches;
use App\Infrastructure\Persistence\Eloquent\CaseActivityRecord;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Infrastructure\Persistence\Eloquent\OutboxMessageRecord;
use App\Infrastructure\Persistence\Eloquent\UserRecord;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

it('flags open cases whose sla deadline has already passed', function () {
    $manager = UserRecord::factory()->manager()->create();
    $now = CarbonImmutable::now();

    $case = CaseRecord::query()->create([
        'id' => (string) Str::uuid(),
        'title' => 'Overdue case',
        'description' => 'Description',
        'status' => 'in_progress',
        'priority' => 'critical',
        'created_by' => $manager->id,
        'sla_due_at' => $now->subHour(),
    ]);

    $breached = app(DetectSlaBreaches::class)->handle($now);

    expect($breached)->toBe(1);

    $case->refresh();
    expect($case->sla_breached_at)->not->toBeNull();

    expect(CaseActivityRecord::query()->where('case_id', $case->id)->where('type', 'case.sla_breached')->count())->toBe(1);
    expect(OutboxMessageRecord::query()->where('aggregate_id', $case->id)->where('event_type', 'case.sla_breached')->count())->toBe(1);
});

it('does not flag a case twice on a second run', function () {
    $manager = UserRecord::factory()->manager()->create();
    $now = CarbonImmutable::now();

    CaseRecord::query()->create([
        'id' => (string) Str::uuid(),
        'title' => 'Overdue case',
        'description' => 'Description',
        'status' => 'in_progress',
        'priority' => 'critical',
        'created_by' => $manager->id,
        'sla_due_at' => $now->subHour(),
    ]);

    app(DetectSlaBreaches::class)->handle($now);
    $secondRun = app(DetectSlaBreaches::class)->handle($now);

    expect($secondRun)->toBe(0);
});

it('does not flag cases that are not yet due or already closed', function () {
    $manager = UserRecord::factory()->manager()->create();
    $now = CarbonImmutable::now();

    CaseRecord::query()->create([
        'id' => (string) Str::uuid(),
        'title' => 'Healthy case',
        'description' => 'Description',
        'status' => 'in_progress',
        'priority' => 'low',
        'created_by' => $manager->id,
        'sla_due_at' => $now->addDay(),
    ]);

    CaseRecord::query()->create([
        'id' => (string) Str::uuid(),
        'title' => 'Closed overdue case',
        'description' => 'Description',
        'status' => 'closed',
        'priority' => 'critical',
        'created_by' => $manager->id,
        'sla_due_at' => $now->subHour(),
        'closed_at' => $now->subMinutes(10),
    ]);

    $breached = app(DetectSlaBreaches::class)->handle($now);

    expect($breached)->toBe(0);
});
