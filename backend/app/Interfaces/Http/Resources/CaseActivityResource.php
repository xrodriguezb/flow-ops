<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Resources;

use App\Infrastructure\Persistence\Eloquent\CaseActivityRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CaseActivityRecord
 */
class CaseActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'description' => $this->description,
            'actor' => $this->actor !== null ? [
                'id' => $this->actor->id,
                'name' => $this->actor->name,
            ] : null,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
