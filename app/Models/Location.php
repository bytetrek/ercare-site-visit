<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
     * The people who are told when a report is submitted for this facility:
     * its active facility managers with inspect access, plus every active
     * regional director. The person who submitted the report is left out.
     *
     * @return Collection<int, User>
     */
    public function reportRecipients(User $submitter): Collection
    {
        $managers = $this->users()
            ->where('users.role', UserRole::FacilityManager)
            ->where('users.is_active', true)
            ->where('location_user.can_inspect', true)
            ->get();

        $directors = User::where('role', UserRole::RegionalDirector)
            ->where('is_active', true)
            ->get();

        $recipients = new Collection;

        foreach ($managers as $manager) {
            if ($manager->id !== $submitter->id) {
                $recipients->push($manager);
            }
        }

        foreach ($directors as $director) {
            if ($director->id !== $submitter->id) {
                $recipients->push($director);
            }
        }

        return $recipients;
    }
}
