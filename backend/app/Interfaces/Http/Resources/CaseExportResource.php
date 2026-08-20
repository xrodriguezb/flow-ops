<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Resources;

use App\Infrastructure\Persistence\Eloquent\CaseExportRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CaseExportRecord
 */
class CaseExportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'filters' => $this->filters,
            'failure_reason' => $this->failure_reason,
            'download_url' => $this->status === 'ready'
                ? route('api.v1.case-exports.download', $this->id)
                : null,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
