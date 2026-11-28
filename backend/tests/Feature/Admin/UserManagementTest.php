<?php

namespace Tests\Feature\Admin;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_and_filter_users(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->tourist()->count(2)->create();
        ProviderProfile::factory()->create();

        $this->actingAs($admin)->getJson(route('admin.users.index'))
            ->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonStructure(['data', 'links', 'meta']);

        $this->actingAs($admin)->getJson(route('admin.users.index', ['role' => 'provider']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.role', 'provider');
    }

    public function test_admin_can_search_users_by_name_or_email(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'مدير الاختبار', 'email' => 'admin@example.com']);
        User::factory()->create(['name' => 'سارة أحمد', 'email' => 'sara@example.com']);
        User::factory()->create(['name' => 'خالد يوسف', 'email' => 'khaled@example.com']);

        $this->actingAs($admin)->getJson(route('admin.users.index', ['search' => 'sara']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'sara@example.com');
    }

    public function test_admin_can_view_a_provider_with_their_profile(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = ProviderProfile::factory()->pending()->create();

        $this->actingAs($admin)->getJson(route('admin.users.show', $profile->user))
            ->assertOk()
            ->assertJsonPath('data.provider.account_status', 'pending');
    }

    public function test_admin_can_block_a_user_and_their_tokens_are_revoked(): void
    {
        $admin = User::factory()->admin()->create();
        $tourist = User::factory()->tourist()->create();
        $tourist->createToken('web');

        $this->actingAs($admin)->patchJson(route('admin.users.status.update', $tourist), ['status' => 'blocked'])
            ->assertOk()
            ->assertJsonPath('data.status', 'blocked');

        $this->assertTrue($tourist->fresh()->isBlocked());
        $this->assertSame(0, $tourist->tokens()->count());
    }

    public function test_admin_can_unblock_a_user(): void
    {
        $admin = User::factory()->admin()->create();
        $tourist = User::factory()->tourist()->create(['status' => 'blocked']);

        $this->actingAs($admin)->patchJson(route('admin.users.status.update', $tourist), ['status' => 'active'])
            ->assertOk()
            ->assertJsonPath('data.status', 'active');
    }

    public function test_admin_cannot_block_an_admin_or_themselves(): void
    {
        $admin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($admin)->patchJson(route('admin.users.status.update', $otherAdmin), ['status' => 'blocked'])
            ->assertForbidden();
        $this->actingAs($admin)->patchJson(route('admin.users.status.update', $admin), ['status' => 'blocked'])
            ->assertForbidden();

        $this->assertFalse($otherAdmin->fresh()->isBlocked());
    }

    public function test_status_must_be_valid(): void
    {
        $admin = User::factory()->admin()->create();
        $tourist = User::factory()->tourist()->create();

        $this->actingAs($admin)->patchJson(route('admin.users.status.update', $tourist), ['status' => 'deleted'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_non_admins_cannot_manage_users(): void
    {
        $tourist = User::factory()->tourist()->create();
        $provider = ProviderProfile::factory()->create()->user;

        foreach ([$tourist, $provider] as $user) {
            $this->actingAs($user)->getJson(route('admin.users.index'))->assertForbidden();
            $this->actingAs($user)->patchJson(route('admin.users.status.update', $tourist), ['status' => 'blocked'])
                ->assertForbidden();
        }
    }

    public function test_guest_cannot_manage_users(): void
    {
        $this->getJson(route('admin.users.index'))->assertUnauthorized();
    }

    public function test_blocked_admin_cannot_manage_users(): void
    {
        $admin = User::factory()->admin()->create(['status' => 'blocked']);

        $this->actingAs($admin)->getJson(route('admin.users.index'))->assertForbidden();
    }
}
