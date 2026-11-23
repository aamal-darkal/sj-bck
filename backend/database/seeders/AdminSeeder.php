<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public const EMAIL = 'admin@smartjourney.test';

    /**
     * Add the demo admin account when it is missing.
     */
    public function run(): void
    {
        if (User::where('email', self::EMAIL)->doesntExist()) {
            User::factory()->admin()->create(['name' => 'مدير النظام', 'email' => self::EMAIL]);
        }
    }
}
