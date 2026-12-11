<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class MainAdminFlagTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_flags_exactly_one_main_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(AdminSeeder::class);

        $this->assertSame([config('auth.main_admin.email')], User::where('is_main_admin', true)->pluck('email')->all());
    }

    public function test_reseeding_flags_an_existing_main_admin(): void
    {
        $admin = User::factory()->admin()->create(['email' => config('auth.main_admin.email')]);

        $this->seed(AdminSeeder::class);

        $this->assertTrue($admin->fresh()->isMainAdmin());
    }

    public function test_the_migration_flags_an_existing_main_admin_only(): void
    {
        $migration = require database_path('migrations/2026_11_28_124326_add_is_main_admin_to_users_table.php');
        $migration->down();
        $admin = User::factory()->admin()->make(['email' => config('auth.main_admin.email')]);
        $other = User::factory()->admin()->make(['email' => 'other-admin@example.com']);
        $tourist = User::factory()->tourist()->make(['email' => 'tourist@example.com']);

        foreach ([$admin, $other, $tourist] as $user) {
            $user->newQuery()->insert($user->getAttributes());
        }

        $migration->up();

        $this->assertSame([config('auth.main_admin.email')], User::where('is_main_admin', true)->pluck('email')->all());
    }

    public function test_the_main_admin_gets_the_configured_address(): void
    {
        config(['auth.main_admin.email' => 'owner@example.com']);

        $this->seed(AdminSeeder::class);

        $this->assertTrue(User::where('email', 'owner@example.com')->sole()->isMainAdmin());
        $this->assertSame(1, User::count());
    }

    public function test_changing_the_configured_address_never_adds_a_second_main_admin(): void
    {
        $this->seed(AdminSeeder::class);
        $main = User::sole();

        config(['auth.main_admin.email' => 'owner@example.com']);
        $this->seed(AdminSeeder::class);

        $this->assertSame([$main->id], User::pluck('id')->all());
        $this->assertTrue($main->fresh()->isMainAdmin());
    }

    public function test_an_address_taken_by_a_tourist_is_not_promoted(): void
    {
        $tourist = User::factory()->tourist()->unverified()->create(['email' => config('auth.main_admin.email')]);

        $this->seed(AdminSeeder::class);

        $this->assertFalse($tourist->fresh()->is_main_admin);
        $this->assertSame('tourist', $tourist->fresh()->role);
        $this->assertFalse($tourist->fresh()->hasVerifiedEmail());
    }

    public function test_the_migration_prefers_the_configured_address(): void
    {
        $migration = require database_path('migrations/2026_11_28_124326_add_is_main_admin_to_users_table.php');
        $migration->down();

        foreach (['admin@smartjourney.test', 'owner@example.com'] as $email) {
            $user = User::factory()->admin()->make(['email' => $email]);
            $user->newQuery()->insert($user->getAttributes());
        }

        config(['auth.main_admin.email' => 'owner@example.com']);
        $migration->up();

        $this->assertSame(['owner@example.com'], User::where('is_main_admin', true)->pluck('email')->all());
    }

    public function test_the_current_user_resource_says_whether_it_is_the_main_admin(): void
    {
        $this->actingAs(User::factory()->mainAdmin()->create())
            ->getJson(route('auth.me'))
            ->assertJsonPath('data.is_main_admin', true);

        $this->actingAs(User::factory()->admin()->create())
            ->getJson(route('auth.me'))
            ->assertJsonPath('data.is_main_admin', false);
    }

    public function test_the_flag_cannot_be_mass_assigned(): void
    {
        $user = User::factory()->admin()->create();

        $user->update(['is_main_admin' => true]);

        $this->assertFalse($user->fresh()->is_main_admin);
    }

    public function test_the_main_admin_role_cannot_change(): void
    {
        $main = User::factory()->mainAdmin()->create();

        $this->expectException(LogicException::class);

        $main->forceFill(['role' => 'tourist'])->save();
    }

    public function test_the_main_admin_cannot_be_blocked_or_lose_the_flag(): void
    {
        $main = User::factory()->mainAdmin()->create();

        foreach ([['status' => 'blocked'], ['is_main_admin' => false]] as $change) {
            try {
                $main->fresh()->forceFill($change)->save();
                $this->fail('The main admin should not change.');
            } catch (LogicException) {
                $this->assertTrue($main->fresh()->isMainAdmin());
                $this->assertSame('active', $main->fresh()->status);
            }
        }
    }

    public function test_the_main_admin_can_still_update_other_fields(): void
    {
        $main = User::factory()->mainAdmin()->create();

        $main->update(['name' => 'مدير جديد']);

        $this->assertSame('مدير جديد', $main->fresh()->name);
    }
}
