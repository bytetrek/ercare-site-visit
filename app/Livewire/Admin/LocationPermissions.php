<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\Location;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The checkbox matrix of which facility manager can view or inspect which facility.
 */
#[Title('Facility access')]
class LocationPermissions extends Component
{
    /**
     * Click on "View". Turning view off also turns inspect off.
     */
    public function toggleView(int $userId, int $locationId): void
    {
        Gate::authorize('manage-users');

        $manager = User::where('role', UserRole::FacilityManager)->findOrFail($userId);
        $location = Location::findOrFail($locationId);

        // What the manager can do at this facility now.
        $canView = false;
        $canInspect = false;

        $access = $manager->locations()->where('locations.id', $location->id)->first();

        if ($access !== null) {
            $canView = $access->pivot->can_view;
            $canInspect = $access->pivot->can_inspect;
        }

        $canView = ! $canView;

        if (! $canView) {
            $canInspect = false;
        }

        $this->saveAccess($manager, $location, $canView, $canInspect);
    }

    /**
     * Click on "Inspect". Turning inspect on also turns view on.
     */
    public function toggleInspect(int $userId, int $locationId): void
    {
        Gate::authorize('manage-users');

        $manager = User::where('role', UserRole::FacilityManager)->findOrFail($userId);
        $location = Location::findOrFail($locationId);

        // What the manager can do at this facility now.
        $canView = false;
        $canInspect = false;

        $access = $manager->locations()->where('locations.id', $location->id)->first();

        if ($access !== null) {
            $canView = $access->pivot->can_view;
            $canInspect = $access->pivot->can_inspect;
        }

        $canInspect = ! $canInspect;

        if ($canInspect) {
            $canView = true;
        }

        $this->saveAccess($manager, $location, $canView, $canInspect);
    }

    /**
     * Save what the manager can do at the facility, then show a toast
     * like "Maria Gonzalez can inspect Frisco."
     *
     * With no view access the access row is removed.
     */
    private function saveAccess(User $manager, Location $location, bool $canView, bool $canInspect): void
    {
        if ($canView) {
            $manager->locations()->syncWithoutDetaching([
                $location->id => [
                    'can_view' => $canView,
                    'can_inspect' => $canInspect,
                ],
            ]);
        } else {
            $manager->locations()->detach($location->id);
        }

        if ($canInspect) {
            $text = __(':name can inspect :facility.', ['name' => $manager->name, 'facility' => $location->name]);
        } elseif ($canView) {
            $text = __(':name can view :facility.', ['name' => $manager->name, 'facility' => $location->name]);
        } else {
            $text = __(':name has no access to :facility.', ['name' => $manager->name, 'facility' => $location->name]);
        }

        Flux::toast(text: $text);
    }

    /**
     * The skeleton shown while the page loads its data.
     */
    public function placeholder(): View
    {
        return view('livewire.admin.table-skeleton');
    }

    public function render(): View
    {
        $locations = Location::where('is_active', true)->orderBy('name')->get();

        // Admins and regional directors see every facility, so they only get a summary row.
        $seeAllUsers = User::where('is_active', true)
            ->whereIn('role', [UserRole::Admin, UserRole::RegionalDirector])
            ->orderBy('name')
            ->get();

        $managers = User::with('locations')
            ->where('is_active', true)
            ->where('role', UserRole::FacilityManager)
            ->orderBy('name')
            ->get();

        // The matrix: what each manager can do at each facility.
        // Everything starts as "no access", then the saved access rows are filled in.
        $access = [];

        foreach ($managers as $manager) {
            foreach ($locations as $location) {
                $access[$manager->id][$location->id] = ['canView' => false, 'canInspect' => false];
            }

            foreach ($manager->locations as $location) {
                // An inactive facility has no column on this page.
                if (! $location->is_active) {
                    continue;
                }

                $access[$manager->id][$location->id] = [
                    'canView' => $location->pivot->can_view,
                    'canInspect' => $location->pivot->can_inspect,
                ];
            }
        }

        return view('livewire.admin.location-permissions', [
            'locations' => $locations,
            'seeAllUsers' => $seeAllUsers,
            'managers' => $managers,
            'access' => $access,
        ]);
    }
}
