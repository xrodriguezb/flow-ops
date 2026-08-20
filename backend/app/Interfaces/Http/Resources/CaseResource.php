<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Resources;

use App\Application\Cases\DTOs\CaseDetail;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CaseDetail
 */
class CaseResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status->value,
            'priority' => $this->priority->value,
            'assignee' => $this->assigneeId !== null ? [
                'id' => $this->assigneeId,
                'name' => $this->assigneeName,
            ] : null,
            'created_by' => [
                'id' => $this->createdById,
                'name' => $this->createdByName,
            ],
            'resolution' => $this->resolution,
            'escalation_reason' => $this->escalationReason,
            'sla' => [
                'due_at' => $this->slaDueAt->toIso8601String(),
                'state' => $this->slaState->value,
                'remaining_seconds' => $this->slaRemainingSeconds,
                'breached_at' => $this->slaBreachedAt?->toIso8601String(),
            ],
            'created_at' => $this->createdAt->toIso8601String(),
            'resolved_at' => $this->resolvedAt?->toIso8601String(),
            'closed_at' => $this->closedAt?->toIso8601String(),
        ];
    }
}
