<?php

namespace Tests\Feature\Auth;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AccessMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'auth:sanctum', 'active', 'role:admin'])
            ->get('api/test/admin-only', fn () => ['ok' => true]);

        Route::middleware(['api', 'auth:sanctum', 'active', 'role:provider', 'provider.approved'])
            ->get('api/test/provider-only', fn () => ['ok' => true]);
    }

    public function test_role_middleware_allows_only_the_given_role(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->getJson('api/test/admin-only')->assertOk();

        $this->actingAs(User::factory()->tourist()->create())
            ->getJson('api/test/admin-only')->assertForbidden();
    }

    public function test_approved_provider_can_use_provider_features(): void
    {
        $profile = ProviderProfile::factory()->create();

        $this->actingAs($profile->user)->getJson('api/test/provider-only')->assertOk();
    }

    public function test_pending_provider_is_blocked_with_the_review_status(): void
    {
        $profile = ProviderProfile::factory()->pending()->create();

        $this->actingAs($profile->user)->getJson('api/test/provider-only')
            ->assertForbidden()
            ->assertJsonPath('account_status', 'pending');
    }

    public function test_rejected_provider_is_blocked(): void
    {
        $profile = ProviderProfile::factory()->rejected()->create();

        $this->actingAs($profile->user)->getJson('api/test/provider-only')
            ->assertForbidden()
            ->assertJsonPath('account_status', 'rejected');
    }

    public function test_tourist_cannot_reach_provider_features(): void
    {
        $this->actingAs(User::factory()->tourist()->create())
            ->getJson('api/test/provider-only')->assertForbidden();
    }
}
