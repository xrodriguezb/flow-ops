<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Carbon\CarbonImmutable;
use Database\Factories\CaseRecordFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $title
 * @property string $description
 * @property string $status
 * @property string $priority
 * @property string|null $assignee_id
 * @property string $created_by
 * @property string|null $resolution
 * @property string|null $escalation_reason
 * @property CarbonImmutable $sla_due_at
 * @property CarbonImmutable|null $sla_breached_at
 * @property CarbonImmutable|null $resolved_at
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable $created_at
 * @property UserRecord|null $assignee
 * @property UserRecord $creator
 */
class CaseRecord extends Model
{
    /** @use HasFactory<CaseRecordFactory> */
    use HasFactory, HasUuids;

    protected $table = 'cases';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sla_due_at' => 'immutable_datetime',
            'sla_breached_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    protected static function newFactory(): CaseRecordFactory
    {
        return CaseRecordFactory::new();
    }

    /**
     * @return BelongsTo<UserRecord, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(UserRecord::class, 'assignee_id');
    }

    /**
     * @return BelongsTo<UserRecord, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(UserRecord::class, 'created_by');
    }

    /**
     * @return HasMany<CaseActivityRecord, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(CaseActivityRecord::class, 'case_id');
    }

    /**
     * @return HasMany<CaseCommentRecord, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(CaseCommentRecord::class, 'case_id');
    }
}
