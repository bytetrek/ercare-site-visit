<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\IssueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something found wrong during an inspection: one "No" answer.
 *
 * @property int $id
 * @property int $inspection_id
 * @property int $inspection_question_id
 * @property int $location_id
 * @property string $description
 * @property string $status
 * @property string|null $resolution_notes
 * @property int|null $resolved_by
 * @property CarbonInterface|null $resolved_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Fillable(['inspection_id', 'inspection_question_id', 'location_id', 'description', 'status', 'resolution_notes', 'resolved_by', 'resolved_at'])]
class Issue extends Model
{
    /** @use HasFactory<IssueFactory> */
    use HasFactory;

    /**
     * Saving an issue bumps its facility's updated_at,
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
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * The inspection that found this issue.
     *
     * @return BelongsTo<Inspection, $this>
     */
    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }

    /**
     * The question that was answered "No".
     *
     * @return BelongsTo<InspectionQuestion, $this>
     */
    public function question(): BelongsTo
    {
        return $this->belongsTo(InspectionQuestion::class, 'inspection_question_id');
    }

    /**
     * The facility the issue is at.
     *
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * The user who resolved the issue. Null while the issue is open.
     *
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
