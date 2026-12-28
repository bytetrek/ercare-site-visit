<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\InspectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One inspection of a facility: the report.
 *
 * @property int $id
 * @property int $location_id
 * @property int $user_id
 * @property CarbonInterface $inspection_date
 * @property string $status
 * @property string|null $additional_notes
 * @property CarbonInterface|null $submitted_at
 * @property CarbonInterface|null $closed_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable(['location_id', 'user_id', 'inspection_date', 'status', 'additional_notes', 'submitted_at', 'closed_at'])]
class Inspection extends Model
{
    /** @use HasFactory<InspectionFactory> */
    use HasFactory;

    /**
     * Saving an inspection bumps its facility's updated_at,
     * which tells the live lists that something changed.
     *
     * @var list<string>
     */
    protected $touches = ['location'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'inspection_date' => 'date',
            'submitted_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * The facility that was inspected.
     *
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * The evaluator: the user who did the inspection.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The top-level questions of this inspection, in order. Sub-questions are not included.
     *
     * @return HasMany<InspectionQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(InspectionQuestion::class)
            ->whereNull('parent_id')
            ->orderBy('sort_order');
    }

    /**
     * The issues created when this inspection was submitted.
     *
     * @return HasMany<Issue, $this>
     */
    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class);
    }
}
