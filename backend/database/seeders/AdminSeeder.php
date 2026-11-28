<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public const EMAIL = 'admin@smartjourney.test';

    /**
     * Add the demo admin account when it is missing, and make sure its email is verified.
     */
    public function run(): void
    {
        $admin = User::where('email', self::EMAIL)->first();

        if (! $admin) {
            User::factory()->admin()->create(['name' => 'مدير النظام', 'email' => self::EMAIL]);

            return;
        }

        if (! $admin->hasVerifiedEmail()) {
            $admin->markEmailAsVerified();
        }
    }
}
