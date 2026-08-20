<?php

declare(strict_types=1);

namespace App\Interfaces\Http\Resources;

use App\Infrastructure\Persistence\Eloquent\CaseCommentRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CaseCommentRecord
 */
class CaseCommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'author' => [
                'id' => $this->author->id,
                'name' => $this->author->name,
            ],
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
