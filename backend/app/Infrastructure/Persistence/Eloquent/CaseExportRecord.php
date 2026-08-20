<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $requested_by
 * @property string $status
 * @property array<string, mixed>|null $filters
 * @property string|null $file_path
 * @property string|null $failure_reason
 * @property CarbonImmutable|null $expires_at
 * @property CarbonImmutable $created_at
 * @property UserRecord|null $requester
 */
class CaseExportRecord extends Model
{
    use HasUuids;

    protected $table = 'case_exports';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'expires_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<UserRecord, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(UserRecord::class, 'requested_by');
    }
}
