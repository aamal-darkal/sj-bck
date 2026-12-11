<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Add the main admin (ADMIN_EMAIL) when there is none, and make sure it is verified.
     * An existing main admin is kept even if ADMIN_EMAIL changed, and its password is never changed.
     */
    public function run(): void
    {
        $email = trim(config('auth.main_admin.email'));
        $admin = User::where('is_main_admin', true)->first() ?? User::where('email', $email)->first();

        if (! $admin) {
            (new User)->forceFill([
                'name' => 'مدير النظام',
                'email' => $email,
                'password' => $this->password(),
                'email_verified_at' => now(),
                'role' => 'admin',
                'is_main_admin' => true,
            ])->save();

            return;
        }

        if ($admin->role !== 'admin') {
            $this->command?->warn("No main admin: {$email} belongs to a {$admin->role} account. Set another ADMIN_EMAIL.");

            return;
        }

        if (! $admin->hasVerifiedEmail()) {
            $admin->markEmailAsVerified();
        }

        if (! $admin->is_main_admin) {
            $admin->forceFill(['is_main_admin' => true])->save();
        } elseif (strcasecmp($admin->email, $email) !== 0) {
            $this->command?->warn("The main admin stays {$admin->email}; ADMIN_EMAIL only names it when it is first created.");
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
