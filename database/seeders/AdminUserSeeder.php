<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Create the admin users. Safe to run more than once.
     *
     * Admins sign in with Google, so they do not need a password.
     * Their real name is copied from Google the first time they sign in.
     */
    public function run(): void
    {
        $adminEmails = [
            'bytetreklimited@gmail.com',
            'kkhan@ercare24.com',
            'hannan@ercare24.com',
            'fofiwe@ercare24.com',
            'rraju@ercare24.com',
            'webmaster@ercare24.com',
        ];

        foreach ($adminEmails as $email) {
            $user = User::where('email', $email)->first();

            // A new admin gets the email as their name until Google fills in the real one.
            // An existing user keeps their name.
            if ($user === null) {
                $user = new User;
                $user->email = $email;
                $user->name = $email;
            }

            $user->role = UserRole::Admin;
            $user->is_active = true;
            $user->save();
        }
    }
}
