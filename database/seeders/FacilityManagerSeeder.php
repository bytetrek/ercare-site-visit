<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;

class FacilityManagerSeeder extends Seeder
{
    /**
     * Create the facility manager who can view and inspect every facility.
     * Safe to run more than once.
     *
     * Run it after LocationSeeder: it gives access to the facilities that exist.
     */
    public function run(): void
    {
        $email = 'design@roundtmc.com';

        $manager = User::where('email', $email)->first();

        // A new user gets the email as their name until Google fills in the real one.
        // An existing user keeps their name.
        if ($manager === null) {
            $manager = new User;
            $manager->email = $email;
            $manager->name = $email;
        }

        $manager->role = UserRole::FacilityManager;
        $manager->is_active = true;
        $manager->save();

        // View and inspect access to every facility.
        $access = [];

        foreach (Location::all() as $location) {
            $access[$location->id] = ['can_view' => true, 'can_inspect' => true];
        }

        $manager->locations()->syncWithoutDetaching($access);
    }
}
