<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Resources;

use App\Application\Cases\DTOs\CaseListItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CaseListItem
 */
class CaseListItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'status' => $this->status->value,
            'priority' => $this->priority->value,
            'assignee' => $this->assigneeId !== null ? [
                'id' => $this->assigneeId,
                'name' => $this->assigneeName,
            ] : null,
            'sla' => [
                'due_at' => $this->slaDueAt->toIso8601String(),
                'state' => $this->slaState->value,
                'remaining_seconds' => $this->slaRemainingSeconds,
            ],
            'created_at' => $this->createdAt->toIso8601String(),
        ];
    }
}
