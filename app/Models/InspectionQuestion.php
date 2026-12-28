<?php

namespace App\Models;

use Database\Factories\InspectionQuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One question asked in one inspection, with its answer.
 * A question with sub-questions is a group and has no answer of its own.
 *
 * @property int $id
 * @property int $inspection_id
 * @property int $checklist_section_id
 * @property int $checklist_question_id
 * @property int|null $parent_id
 * @property string $text
 * @property bool $creates_issue
 * @property string|null $answer
 * @property string|null $explanation
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['inspection_id', 'checklist_section_id', 'checklist_question_id', 'parent_id', 'text', 'creates_issue', 'answer', 'explanation', 'sort_order'])]
class InspectionQuestion extends Model
{
    /** @use HasFactory<InspectionQuestionFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'creates_issue' => 'boolean',
        ];
    }

    /**
     * The checklist section this question belongs to.
     *
     * @return BelongsTo<ChecklistSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(ChecklistSection::class, 'checklist_section_id');
    }

    /**
     * The group this sub-question sits under. Null for a top-level question.
     *
     * @return BelongsTo<InspectionQuestion, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(InspectionQuestion::class, 'parent_id');
    }

    /**
     * The sub-questions of this question, in order.
     *
     * @return HasMany<InspectionQuestion, $this>
     */
    public function subQuestions(): HasMany
    {
        return $this->hasMany(InspectionQuestion::class, 'parent_id')
            ->orderBy('sort_order');
    }
}
