<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;

test('the six admins are seeded as active admins', function () {
    $this->seed(AdminUserSeeder::class);

    $adminEmails = [
        'bytetreklimited@gmail.com',
        'kkhan@ercare24.com',
        'hannan@ercare24.com',
        'fofiwe@ercare24.com',
        'rraju@ercare24.com',
        'webmaster@ercare24.com',
    ];

    foreach ($adminEmails as $email) {
        $this->assertDatabaseHas('users', [
            'email' => $email,
            'role' => UserRole::Admin->value,
            'is_active' => true,
        ]);
    }
});

test('running the seeder twice does not create duplicate admins', function () {
    $this->seed(AdminUserSeeder::class);
    $this->seed(AdminUserSeeder::class);

    expect(User::count())->toBe(6);
});

test('an existing user keeps their name and becomes an active admin', function () {
    $user = User::factory()->inactive()->create([
        'email' => 'kkhan@ercare24.com',
        'name' => 'Real Name From Google',
    ]);

    $this->seed(AdminUserSeeder::class);

    $user->refresh();

    expect($user->name)->toBe('Real Name From Google');
    expect($user->role)->toBe(UserRole::Admin);
    expect($user->is_active)->toBeTrue();
});
