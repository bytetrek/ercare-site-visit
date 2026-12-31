<?php

namespace App\Models;

use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A SignatureCare emergency center. Shown as "Facility" in the UI.
 *
 * @property int $id
 * @property string $name
 * @property string|null $address
 * @property string|null $city
 * @property string $state
 * @property bool $is_active
 * @property bool $name_to_be_confirmed
 * @property LocationUser $pivot The user's access row. Only set when the facility was loaded through User::locations().
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'address', 'city', 'state', 'is_active', 'name_to_be_confirmed'])]
class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'name_to_be_confirmed' => 'boolean',
        ];
    }

    /**
     * The facility managers who were given access to this facility.
     *
     * @return BelongsToMany<User, $this, LocationUser>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->using(LocationUser::class)
            ->withPivot('can_view', 'can_inspect')
            ->withTimestamps();
    }

    /**
     * The inspections done at this facility, drafts included.
     *
     * @return HasMany<Inspection, $this>
     */
    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }

    /**
     * The issues found at this facility, open and resolved.
     *
     * @return HasMany<Issue, $this>
     */
    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class);
    }
}
