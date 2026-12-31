<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Create the 8 open SignatureCare facilities from ercare24.com, all in Texas.
     *
     * Safe to run more than once. A facility that already exists only gets its
     * empty address or city filled in: what an admin edited is never overwritten.
     */
    public function run(): void
    {
        $facilities = [
            ['name' => 'Aggieland', 'address' => '948 William D. Fitch Pkwy', 'city' => 'College Station'],
            ['name' => 'College Station', 'address' => '1512 Texas Ave S, Suite 500', 'city' => 'College Station'],
            ['name' => 'Frisco', 'address' => '16300 State Hwy 121', 'city' => 'Frisco'],
            ['name' => 'Killeen', 'address' => '800 W. Central TX Expy', 'city' => 'Killeen'],
            ['name' => 'Midland', 'address' => '5409 West Wadley Ave.', 'city' => 'Midland'],
            ['name' => 'Odessa', 'address' => '2731 N. Grandview Ave.', 'city' => 'Odessa'],
            // The Preston facility is in Plano, but it keeps the name "Preston".
            ['name' => 'Preston', 'address' => '1905 Preston Road', 'city' => 'Plano'],
            ['name' => 'Texarkana', 'address' => '2001 Mall Drive', 'city' => 'Texarkana'],
        ];

        foreach ($facilities as $facility) {
            $location = Location::where('name', $facility['name'])->first();

            if ($location === null) {
                Location::create([
                    'name' => $facility['name'],
                    'address' => $facility['address'],
                    'city' => $facility['city'],
                    'state' => 'TX',
                    'is_active' => true,
                ]);

                continue;
            }

            if ($location->address === null || $location->address === '') {
                $location->address = $facility['address'];
            }

            if ($location->city === null || $location->city === '') {
                $location->city = $facility['city'];
            }

            // save() does nothing when neither field changed.
            $location->save();
        }
    }
}
