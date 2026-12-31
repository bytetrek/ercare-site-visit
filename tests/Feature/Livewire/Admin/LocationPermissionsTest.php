<?php

use App\Livewire\Admin\LocationPermissions;
use App\Models\Location;
use App\Models\User;
use Livewire\Livewire;

test('admins can open the facility access page', function () {
    // Load the page itself, not its loading skeleton.
    Livewire::withoutLazyLoading();

    $admin = User::factory()->admin()->create();
    User::factory()->regionalDirector()->create(['name' => 'Rita Director']);
    User::factory()->create(['name' => 'Maria Gonzalez']);
    Location::factory()->create(['name' => 'Frisco']);
    Location::factory()->inactive()->create(['name' => 'Old Clinic']);

    $this->actingAs($admin)
        ->get(route('admin.access'))
        ->assertOk()
        ->assertSee('Rita Director')
        ->assertSee('All facilities, automatically')
        ->assertSee('Maria Gonzalez')
        ->assertSee('Frisco')
        ->assertDontSee('Old Clinic');
});

test('access changes are forbidden for non-admins', function () {
    $manager = User::factory()->create();
    $location = Location::factory()->create();

    Livewire::actingAs($manager)
        ->test(LocationPermissions::class)
        ->call('toggleInspect', $manager->id, $location->id)
        ->assertForbidden();

    $this->assertDatabaseCount('location_user', 0);
});

test('ticking view gives view-only access', function () {
    $admin = User::factory()->admin()->create();
    $manager = User::factory()->create();
    $location = Location::factory()->create();

    Livewire::actingAs($admin)
        ->test(LocationPermissions::class)
        ->call('toggleView', $manager->id, $location->id);

    $this->assertDatabaseHas('location_user', [
        'user_id' => $manager->id,
        'location_id' => $location->id,
        'can_view' => true,
        'can_inspect' => false,
    ]);
    $this->assertDatabaseCount('location_user', 1);
});

test('ticking inspect also ticks view', function () {
    $admin = User::factory()->admin()->create();
    $manager = User::factory()->create();
    $location = Location::factory()->create();

    Livewire::actingAs($admin)
        ->test(LocationPermissions::class)
        ->call('toggleInspect', $manager->id, $location->id);

    $this->assertDatabaseHas('location_user', [
        'user_id' => $manager->id,
        'location_id' => $location->id,
        'can_view' => true,
        'can_inspect' => true,
    ]);
    $this->assertDatabaseCount('location_user', 1);
});

test('unticking view also unticks inspect', function () {
    $admin = User::factory()->admin()->create();
    $manager = User::factory()->create();
    $location = Location::factory()->create();
    $manager->locations()->attach($location, ['can_view' => true, 'can_inspect' => true]);

    Livewire::actingAs($admin)
        ->test(LocationPermissions::class)
        ->call('toggleView', $manager->id, $location->id);

    // With no access left, the access row is removed.
    $this->assertDatabaseCount('location_user', 0);
});

test('unticking inspect keeps view', function () {
    $admin = User::factory()->admin()->create();
    $manager = User::factory()->create();
    $location = Location::factory()->create();
    $manager->locations()->attach($location, ['can_view' => true, 'can_inspect' => true]);

    Livewire::actingAs($admin)
        ->test(LocationPermissions::class)
        ->call('toggleInspect', $manager->id, $location->id);

    $this->assertDatabaseHas('location_user', [
        'user_id' => $manager->id,
        'location_id' => $location->id,
        'can_view' => true,
        'can_inspect' => false,
    ]);
    $this->assertDatabaseCount('location_user', 1);
});

test('access rows cannot be set for admins or regional directors', function (string $factoryState) {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->{$factoryState}()->create();
    $location = Location::factory()->create();

    Livewire::actingAs($admin)
        ->test(LocationPermissions::class)
        ->call('toggleInspect', $user->id, $location->id)
        ->assertNotFound();

    $this->assertDatabaseCount('location_user', 0);
})->with([
    'admin' => 'admin',
    'regional director' => 'regionalDirector',
]);
