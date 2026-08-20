<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $case_id
 * @property string $author_id
 * @property string $body
 * @property UserRecord|null $author
 */
class CaseCommentRecord extends Model
{
    use HasUuids;

    protected $table = 'case_comments';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    /**
     * @return BelongsTo<UserRecord, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(UserRecord::class, 'author_id');
    }
}
