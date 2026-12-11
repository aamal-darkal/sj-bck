<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeededAccountsVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_seeded_account_has_a_verified_email(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::whereNull('email_verified_at')->count());
        $this->assertSame(['admin', 'provider', 'tourist'], User::distinct()->orderBy('role')->pluck('role')->all());
    }

    public function test_seeded_demo_accounts_can_use_their_protected_routes(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->actingAs(User::where('email', config('auth.main_admin.email'))->sole())
            ->getJson(route('admin.users.index'))->assertOk();
        $this->actingAs(User::where('email', 'tourist@smartjourney.test')->sole())
            ->getJson(route('plans.index'))->assertOk();
        $this->actingAs(User::where('role', 'provider')->orderBy('id')->first())
            ->getJson(route('provider.profile.show'))->assertOk();
    }

    public function test_reseeding_verifies_an_existing_unverified_main_admin(): void
    {
        $admin = User::factory()->admin()->unverified()->create(['email' => config('auth.main_admin.email'), 'name' => 'مدير قديم']);

        $this->seed(AdminSeeder::class);

        $this->assertTrue($admin->fresh()->hasVerifiedEmail());
        $this->assertSame('مدير قديم', $admin->fresh()->name);
        $this->assertSame(1, User::where('email', config('auth.main_admin.email'))->count());
    }

    public function test_reseeding_keeps_the_verification_date_of_a_verified_admin(): void
    {
        $admin = User::factory()->admin()->create(['email' => config('auth.main_admin.email'), 'email_verified_at' => '2026-01-01 10:00:00']);

        $this->seed(AdminSeeder::class);

        $this->assertSame('2026-01-01 10:00:00', $admin->fresh()->email_verified_at->format('Y-m-d H:i:s'));
    }
}
