<?php

namespace App\Models;

use Database\Factories\ChecklistSectionFactory;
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
class ChecklistSection extends Model
{
    /** @use HasFactory<ChecklistSectionFactory> */
    use HasFactory;

    /**
     * The top-level questions of this section, in order. Sub-items are not included.
     *
     * @return HasMany<ChecklistQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(ChecklistQuestion::class)
            ->whereNull('parent_id')
            ->orderBy('sort_order');
    }
}
