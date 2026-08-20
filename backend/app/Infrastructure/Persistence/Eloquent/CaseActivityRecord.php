<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $case_id
 * @property string|null $actor_id
 * @property string $type
 * @property string $description
 * @property CarbonImmutable $created_at
 * @property UserRecord|null $actor
 */
class CaseActivityRecord extends Model
{
    use HasUuids;

    protected $table = 'case_activities';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<UserRecord, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(UserRecord::class, 'actor_id');
    }
}
