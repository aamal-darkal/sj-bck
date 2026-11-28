<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public const EMAIL = 'admin@smartjourney.test';

    /**
     * Add the main admin account when it is missing, and make sure it is verified and flagged as the main admin.
     */
    public function run(): void
    {
        $admin = User::where('email', self::EMAIL)->first();

        if (! $admin) {
            User::factory()->mainAdmin()->create(['name' => 'مدير النظام', 'email' => self::EMAIL]);

            return;
        }

        if (! $admin->hasVerifiedEmail()) {
            $admin->markEmailAsVerified();
        }

        if ($admin->role === 'admin' && ! $admin->is_main_admin) {
            $admin->forceFill(['is_main_admin' => true])->save();
        }
    }
}
