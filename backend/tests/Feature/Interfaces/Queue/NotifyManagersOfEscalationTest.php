<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Infrastructure\Persistence\Eloquent\UserRecord;
use App\Interfaces\Queue\Jobs\NotifyManagersOfEscalation;
use App\Notifications\CaseEscalatedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

it('notifies every manager and admin about an escalated case', function () {
    Notification::fake();

    $manager = UserRecord::factory()->manager()->create();
    $admin = UserRecord::factory()->admin()->create();
    UserRecord::factory()->agent()->create();

    $case = CaseRecord::query()->create([
        'id' => (string) Str::uuid(),
        'title' => 'Escalated case',
        'description' => 'Description',
        'status' => 'escalated',
        'priority' => 'high',
        'escalation_reason' => 'Needs specialist review.',
        'created_by' => $manager->id,
        'sla_due_at' => CarbonImmutable::now()->addHours(12),
    ]);

    (new NotifyManagersOfEscalation('outbox-message-id', $case->id))->handle();

    Notification::assertSentTo($manager, CaseEscalatedNotification::class);
    Notification::assertSentTo($admin, CaseEscalatedNotification::class);
});

it('only pushes one queued job when the same outbox message is dispatched twice', function () {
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

    NotifyManagersOfEscalation::dispatch('same-outbox-message-id', $case->id);
    NotifyManagersOfEscalation::dispatch('same-outbox-message-id', $case->id);

    Queue::assertPushed(NotifyManagersOfEscalation::class, 1);
});
