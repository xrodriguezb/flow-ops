<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Cases\Enums\CasePriority;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Infrastructure\Persistence\Eloquent\UserRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CaseRecord>
 */
class CaseRecordFactory extends Factory
{
    protected $model = CaseRecord::class;

    private const TITLES = [
        'Duplicate charge on subscription renewal',
        'Refund not credited to customer wallet',
        'Payout stuck in processing for four days',
        'Chargeback dispute missing evidence',
        'Customer unable to update billing address',
        'Webhook delivery failing for merchant account',
        'Suspicious login flagged by fraud review',
        'Currency conversion mismatch on settlement',
        'Merchant onboarding document rejected in error',
        'API key rotation broke integration',
        'Recurring payment failed silently for three cycles',
        'Support ticket escalated from live chat',
    ];

    public function definition(): array
    {
        $priority = fake()->randomElement(CasePriority::cases());
        $createdAt = CarbonImmutable::instance(fake()->dateTimeBetween('-14 days', '-1 hours'));

        return [
            'id' => (string) Str::uuid(),
            'title' => fake()->randomElement(self::TITLES),
            'description' => fake()->paragraph(3),
            'status' => 'pending_review',
            'priority' => $priority->value,
            'created_by' => UserRecord::factory()->manager(),
            'sla_due_at' => $createdAt->addHours($priority->targetHours()),
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }

    public function assignedTo(UserRecord $agent): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'assigned',
            'assignee_id' => $agent->id,
        ]);
    }

    public function inProgress(UserRecord $agent): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'in_progress',
            'assignee_id' => $agent->id,
        ]);
    }

    public function escalated(UserRecord $agent): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'escalated',
            'assignee_id' => $agent->id,
            'escalation_reason' => 'Requires specialist review beyond first line support.',
        ]);
    }

    public function resolved(UserRecord $agent): static
    {
        return $this->state(function (array $attributes) use ($agent) {
            $resolvedAt = CarbonImmutable::instance($attributes['created_at'])->addHours(6);

            return [
                'status' => 'resolved',
                'assignee_id' => $agent->id,
                'resolution' => 'Issue confirmed and corrected, customer notified of the outcome.',
                'resolved_at' => $resolvedAt,
            ];
        });
    }

    public function closed(UserRecord $agent): static
    {
        return $this->state(function (array $attributes) use ($agent) {
            $resolvedAt = CarbonImmutable::instance($attributes['created_at'])->addHours(6);

            return [
                'status' => 'closed',
                'assignee_id' => $agent->id,
                'resolution' => 'Issue confirmed and corrected, customer notified of the outcome.',
                'resolved_at' => $resolvedAt,
                'closed_at' => $resolvedAt->addDay(),
            ];
        });
    }

    public function breached(): static
    {
        return $this->state(function (array $attributes) {
            $createdAt = CarbonImmutable::instance($attributes['created_at']);
            $dueAt = CarbonImmutable::instance($attributes['sla_due_at']);

            return [
                'sla_due_at' => $createdAt->addMinutes(30)->min($dueAt),
                'sla_breached_at' => $createdAt->addMinutes(45),
            ];
        });
    }
}
