<?php

namespace App\Models;

use Database\Factories\ChecklistQuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One question of the inspection checklist. A question with a parent is a sub-item.
 *
 * @property int $id
 * @property int $checklist_section_id
 * @property int|null $parent_id
 * @property string $text
 * @property bool $creates_issue
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['checklist_section_id', 'parent_id', 'text', 'creates_issue', 'is_active', 'sort_order'])]
class ChecklistQuestion extends Model
{
    /** @use HasFactory<ChecklistQuestionFactory> */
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
            'is_active' => 'boolean',
        ];
    }

    /**
     * The section this question belongs to.
     *
     * @return BelongsTo<ChecklistSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(ChecklistSection::class, 'checklist_section_id');
    }

    /**
     * The question this sub-item sits under. Null for a top-level question.
     *
     * @return BelongsTo<ChecklistQuestion, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(ChecklistQuestion::class, 'parent_id');
    }

    /**
     * The sub-items of this question, in order.
     *
     * @return HasMany<ChecklistQuestion, $this>
     */
    public function subQuestions(): HasMany
    {
        return $this->hasMany(ChecklistQuestion::class, 'parent_id')
            ->orderBy('sort_order');
    }
}
