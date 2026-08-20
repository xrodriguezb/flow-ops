<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Infrastructure\Persistence\Eloquent\OutboxMessageRecord;
use App\Infrastructure\Persistence\Eloquent\UserRecord;
use App\Interfaces\Queue\Jobs\NotifyManagersOfEscalation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

it('dispatches a job for each unprocessed outbox message and marks it processed', function () {
    Queue::fake();

    $manager = UserRecord::factory()->manager()->create();
    $case = CaseRecord::query()->create([
        'id' => (string) Str::uuid(),
        'title' => 'Escalated case',
        'description' => 'Description',
        'status' => 'escalated',
        'priority' => 'high',
        'created_by' => $manager->id,
        'sla_due_at' => CarbonImmutable::now()->addHours(12),
    ]);

    $message = OutboxMessageRecord::query()->create([
        'aggregate_type' => 'case',
        'aggregate_id' => $case->id,
        'event_type' => 'case.escalated',
        'payload' => ['case_id' => $case->id],
        'available_at' => CarbonImmutable::now(),
    ]);

    $this->artisan('outbox:process')->assertSuccessful();

    Queue::assertPushedOn('notifications', NotifyManagersOfEscalation::class);

    $message->refresh();
    expect($message->processed_at)->not->toBeNull()
        ->and($message->attempts)->toBe(1);
});

it('does not redispatch a message that has already been processed', function () {
    Queue::fake();

    $manager = UserRecord::factory()->manager()->create();
    $case = CaseRecord::query()->create([
        'id' => (string) Str::uuid(),
        'title' => 'Escalated case',
        'description' => 'Description',
        'status' => 'escalated',
        'priority' => 'high',
        'created_by' => $manager->id,
        'sla_due_at' => CarbonImmutable::now()->addHours(12),
    ]);

    OutboxMessageRecord::query()->create([
        'aggregate_type' => 'case',
        'aggregate_id' => $case->id,
        'event_type' => 'case.escalated',
        'payload' => ['case_id' => $case->id],
        'available_at' => CarbonImmutable::now(),
        'processed_at' => CarbonImmutable::now(),
    ]);

    $this->artisan('outbox:process')->assertSuccessful();

    Queue::assertNotPushed(NotifyManagersOfEscalation::class);
});
