<?php

use App\Models\Location;
use Database\Seeders\LocationSeeder;

test('the eight facilities are seeded as active Texas facilities', function () {
    $this->seed(LocationSeeder::class);

    expect(Location::count())->toBe(8);

    foreach (['Aggieland', 'College Station', 'Frisco', 'Killeen', 'Midland', 'Odessa', 'Preston', 'Texarkana'] as $name) {
        $this->assertDatabaseHas('locations', [
            'name' => $name,
            'state' => 'TX',
            'is_active' => true,
            'name_to_be_confirmed' => false,
        ]);
    }

    $this->assertDatabaseHas('locations', [
        'name' => 'Preston',
        'address' => '1905 Preston Road',
        'city' => 'Plano',
    ]);
});

test('an existing facility only gets its empty address and city filled in', function () {
    $preston = Location::factory()->create(['name' => 'Preston', 'address' => null, 'city' => null]);
    $frisco = Location::factory()->inactive()->create(['name' => 'Frisco', 'address' => '123 Main St', 'city' => 'Old Town']);

    $this->seed(LocationSeeder::class);

    // The empty fields are filled in.
    expect($preston->refresh()->address)->toBe('1905 Preston Road');
    expect($preston->city)->toBe('Plano');

    // What an admin edited stays as it is.
    expect($frisco->refresh()->address)->toBe('123 Main St');
    expect($frisco->city)->toBe('Old Town');
    expect($frisco->is_active)->toBeFalse();
});

test('running the seeder twice does not create duplicate facilities', function () {
    $this->seed(LocationSeeder::class);
    $this->seed(LocationSeeder::class);

    expect(Location::count())->toBe(8);
});
