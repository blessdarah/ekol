<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A scheme of work sub-topic a lesson covered, fully or in part.
 *
 * @property string $id
 * @property string $teaching_log_id
 * @property string $scheme_item_id
 * @property string $coverage
 */
class TeachingLogItem extends Model
{
    use HasUuids;

    public const string FULL = 'full';

    public const string PARTLY = 'partly';

    public const array COVERAGES = [self::FULL, self::PARTLY];

    protected $fillable = [
        'teaching_log_id',
        'scheme_item_id',
        'coverage',
    ];

    /**
     * @return BelongsTo<TeachingLog, $this>
     */
    public function teachingLog(): BelongsTo
    {
        return $this->belongsTo(TeachingLog::class);
    }

    /**
     * @return BelongsTo<SchemeItem, $this>
     */
    public function schemeItem(): BelongsTo
    {
        return $this->belongsTo(SchemeItem::class);
    }
}
