<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Infrastructure\Persistence\Eloquent\CaseActivityRecord;
use App\Infrastructure\Persistence\Eloquent\CaseCommentRecord;
use App\Infrastructure\Persistence\Eloquent\CaseRecord;
use App\Infrastructure\Persistence\Eloquent\UserRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class CaseSeeder extends Seeder
{
    public function run(): void
    {
        $manager = UserRecord::where('email', 'manager@flowops.test')->firstOrFail();
        $agents = UserRecord::where('role', 'agent')->get();

        // A few pending cases, fresh and unassigned.
        CaseRecord::factory()->count(3)->create(['created_by' => $manager->id]);

        // Assigned, healthy SLA.
        foreach ($agents->take(2) as $agent) {
            $case = CaseRecord::factory()->assignedTo($agent)->create(['created_by' => $manager->id]);
            $this->recordCreationAndAssignment($case, $manager, $agent);
        }

        // In progress, healthy SLA.
        foreach ($agents as $agent) {
            $case = CaseRecord::factory()->inProgress($agent)->create(['created_by' => $manager->id]);
            $this->recordCreationAndAssignment($case, $manager, $agent);
            $this->activity($case, 'case.started', 'Work started on the case.', $agent, $case->created_at->addMinutes(20));
        }

        // In progress, breached SLA.
        $agent = $agents->first();
        $case = CaseRecord::factory()->inProgress($agent)->breached()->create(['created_by' => $manager->id]);
        $this->recordCreationAndAssignment($case, $manager, $agent);
        $this->activity($case, 'case.started', 'Work started on the case.', $agent, $case->created_at->addMinutes(20));
        $this->activity($case, 'case.sla_breached', 'SLA breached.', null, $case->sla_breached_at);

        // Escalated.
        $agent = $agents->skip(1)->first();
        $case = CaseRecord::factory()->escalated($agent)->create(['created_by' => $manager->id]);
        $this->recordCreationAndAssignment($case, $manager, $agent);
        $this->activity($case, 'case.started', 'Work started on the case.', $agent, $case->created_at->addMinutes(20));
        $this->activity($case, 'case.escalated', 'Case escalated: '.$case->escalation_reason, $manager, $case->created_at->addHours(2));

        // Resolved.
        $agent = $agents->skip(2)->first();
        $case = CaseRecord::factory()->resolved($agent)->create(['created_by' => $manager->id]);
        $this->recordCreationAndAssignment($case, $manager, $agent);
        $this->activity($case, 'case.started', 'Work started on the case.', $agent, $case->created_at->addMinutes(20));
        $this->activity($case, 'case.resolved', 'Case resolved.', $agent, $case->resolved_at);
        CaseCommentRecord::query()->create([
            'case_id' => $case->id,
            'author_id' => $agent->id,
            'body' => 'Confirmed with the provider and corrected the ledger entry.',
        ]);

        // Closed.
        $agent = $agents->first();
        $case = CaseRecord::factory()->closed($agent)->create(['created_by' => $manager->id]);
        $this->recordCreationAndAssignment($case, $manager, $agent);
        $this->activity($case, 'case.started', 'Work started on the case.', $agent, $case->created_at->addMinutes(20));
        $this->activity($case, 'case.resolved', 'Case resolved.', $agent, $case->resolved_at);
        $this->activity($case, 'case.closed', 'Case closed.', $manager, $case->closed_at);
    }

    private function recordCreationAndAssignment(CaseRecord $case, UserRecord $manager, UserRecord $agent): void
    {
        $this->activity($case, 'case.created', 'Case created.', $manager, $case->created_at);

        if ($case->assignee_id !== null) {
            $this->activity($case, 'case.assigned', 'Case assigned.', $manager, $case->created_at->addMinutes(5));
        }
    }

    private function activity(
        CaseRecord $case,
        string $type,
        string $description,
        ?UserRecord $actor,
        CarbonImmutable $at,
    ): void {
        CaseActivityRecord::query()->create([
            'case_id' => $case->id,
            'actor_id' => $actor?->id,
            'type' => $type,
            'description' => $description,
            'created_at' => $at,
        ]);
    }
}
