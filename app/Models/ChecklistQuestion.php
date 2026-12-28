<?php

namespace App\Models;

use Database\Factories\TemplateItemFactory;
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
 * @property int $template_section_id
 * @property int|null $parent_item_id
 * @property string $measure_text
 * @property bool $creates_issue
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['template_section_id', 'parent_item_id', 'measure_text', 'creates_issue', 'is_active', 'sort_order'])]
class TemplateItem extends Model
{
    /** @use HasFactory<TemplateItemFactory> */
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
     * @return BelongsTo<TemplateSection, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(TemplateSection::class, 'template_section_id');
    }

    /**
     * The question this sub-item sits under. Null for a top-level question.
     *
     * @return BelongsTo<TemplateItem, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(TemplateItem::class, 'parent_item_id');
    }

    /**
     * The sub-items of this question, in order.
     *
     * @return HasMany<TemplateItem, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(TemplateItem::class, 'parent_item_id')
            ->orderBy('sort_order');
    }
}
