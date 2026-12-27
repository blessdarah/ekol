<?php

namespace App\Models;

use App\Enums\AssessmentKind;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One row per subject covered by an assessment. The sheet carries its
 * own copy of the coefficient, taken from coefficient_id when it is
 * written. Editing the subject's coefficient reaches only sheets of
 * plans still open, so closed and published results never move.
 *
 * @property string $id
 * @property string $assessment_id
 * @property string $subject_id
 * @property string $coefficient_id
 * @property string $sequence_coeff
 * @property string $exam_coeff
 * @property string $max_score
 * @property string|null $examiner_id
 * @property string|null $venue
 * @property Carbon|null $submitted_at
 * @property string|null $submitted_by
 */
class AssessmentSubject extends Model
{
    use HasUuids;

    protected $table = 'assessment_subjects';

    protected $fillable = [
        'assessment_id',
        'subject_id',
        'coefficient_id',
        'sequence_coeff',
        'exam_coeff',
        'max_score',
        'examiner_id',
        'venue',
        'submitted_at',
        'submitted_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (AssessmentSubject $sheet): void {
            if ($sheet->getAttribute('sequence_coeff') !== null && $sheet->getAttribute('exam_coeff') !== null) {
                return;
            }

            $coefficient = Coefficient::whereKey($sheet->coefficient_id)->firstOrFail();
            $sheet->setAttribute('sequence_coeff', $sheet->getAttribute('sequence_coeff') ?? $coefficient->sequence_coeff);
            $sheet->setAttribute('exam_coeff', $sheet->getAttribute('exam_coeff') ?? $coefficient->exam_coeff);
        });
    }

    /**
     * The weight this sheet's marks carry in an assessment of the kind.
     */
    public function weightFor(AssessmentKind $kind): float
    {
        return (float) ($kind === AssessmentKind::Exam ? $this->exam_coeff : $this->sequence_coeff);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Assessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function examiner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examiner_id');
    }

    /**
     * @return BelongsTo<Coefficient, $this>
     */
    public function coefficient(): BelongsTo
    {
        return $this->belongsTo(Coefficient::class);
    }

    /**
     * @return HasMany<Mark, $this>
     */
    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }
}
