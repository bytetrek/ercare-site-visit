<?php

use App\Enums\UserRole;
use App\Models\Location;
use App\Models\User;
use Database\Seeders\FacilityManagerSeeder;

test('the facility manager is seeded with view and inspect access to every facility', function () {
    $activeLocation = Location::factory()->create();
    $inactiveLocation = Location::factory()->inactive()->create();

    $this->seed(FacilityManagerSeeder::class);

    $manager = User::where('email', 'design@roundtmc.com')->firstOrFail();

    expect($manager->role)->toBe(UserRole::FacilityManager);
    expect($manager->is_active)->toBeTrue();

    foreach ([$activeLocation, $inactiveLocation] as $location) {
        $this->assertDatabaseHas('location_user', [
            'user_id' => $manager->id,
            'location_id' => $location->id,
            'can_view' => true,
            'can_inspect' => true,
        ]);
    }
});

test('running the seeder twice does not create a second user or access row', function () {
    Location::factory()->create();

    $this->seed(FacilityManagerSeeder::class);
    $this->seed(FacilityManagerSeeder::class);

    expect(User::count())->toBe(1);
    $this->assertDatabaseCount('location_user', 1);
});

test('an existing user keeps their name', function () {
    $user = User::factory()->create([
        'email' => 'design@roundtmc.com',
        'name' => 'Real Name From Google',
    ]);

    $this->seed(FacilityManagerSeeder::class);

    expect($user->refresh()->name)->toBe('Real Name From Google');
});
