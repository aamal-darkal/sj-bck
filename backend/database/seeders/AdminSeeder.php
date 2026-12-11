<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public const EMAIL = 'admin@smartjourney.test';

    /**
     * Add the main admin account when it is missing, and make sure it is verified and flagged as the main admin.
     * An existing password is never changed.
     */
    public function run(): void
    {
        $admin = User::where('email', self::EMAIL)->first();

        if (! $admin) {
            (new User)->forceFill([
                'name' => 'مدير النظام',
                'email' => self::EMAIL,
                'password' => $this->password(),
                'email_verified_at' => now(),
                'role' => 'admin',
                'is_main_admin' => true,
            ])->save();

            return;
        }

        if (! $admin->hasVerifiedEmail()) {
            $admin->markEmailAsVerified();
        }

        if ($admin->role === 'admin' && ! $admin->is_main_admin) {
            $admin->forceFill(['is_main_admin' => true])->save();
        }
    }

    /**
     * ADMIN_PASSWORD when set; otherwise the demo password, accepted only in local and testing environments.
     */
    private function password(): string
    {
        $password = config('auth.main_admin.password');

        if (filled($password)) {
            return $password;
        }

        if (app()->environment(['local', 'testing'])) {
            return 'password';
        }

        throw new RuntimeException('Set ADMIN_PASSWORD before seeding: it becomes the password of the main admin.');
    }
}
