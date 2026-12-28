<?php

namespace App\Models;

use Database\Factories\TemplateSectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One section of the inspection checklist (Facilities, Pharmacy, Lab...).
 *
 * @property int $id
 * @property string $section_key
 * @property string $section_name
 * @property int $sort_order
 * @property string $default_answer
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['section_key', 'section_name', 'sort_order', 'default_answer'])]
class TemplateSection extends Model
{
    /** @use HasFactory<TemplateSectionFactory> */
    use HasFactory;

    /**
     * The top-level questions of this section, in order. Sub-items are not included.
     *
     * @return HasMany<TemplateItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(TemplateItem::class)
            ->whereNull('parent_item_id')
            ->orderBy('sort_order');
    }
}
