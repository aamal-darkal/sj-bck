<?php

namespace Tests\Feature\Auth;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EmailVerificationGateTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function protectedRoutes(): array
    {
        return [
            'tourist plans' => ['tourist', 'plans.index'],
            'tourist bookings' => ['tourist', 'bookings.index'],
            'tourist complaints' => ['tourist', 'complaints.index'],
            'notifications' => ['tourist', 'notifications.index'],
            'provider profile' => ['provider', 'provider.profile.show'],
            'provider services' => ['provider', 'provider.services.index'],
            'admin users' => ['admin', 'admin.users.index'],
            'admin complaints' => ['admin', 'admin.complaints.index'],
        ];
    }

    #[DataProvider('protectedRoutes')]
    public function test_unverified_account_is_blocked_on_protected_routes(string $role, string $route): void
    {
        $this->actingAs($this->account($role, verified: false))
            ->getJson(route($route))
            ->assertForbidden()
            ->assertJsonPath('reason', 'email_unverified')
            ->assertJsonPath('message', 'يرجى تأكيد بريدك الإلكتروني أولاً.');
    }

    #[DataProvider('protectedRoutes')]
    public function test_verified_account_reaches_protected_routes(string $role, string $route): void
    {
        $this->actingAs($this->account($role, verified: true))
            ->getJson(route($route))
            ->assertOk();
    }

    public function test_unverified_account_cannot_write(): void
    {
        $this->actingAs(User::factory()->tourist()->unverified()->create())
            ->postJson(route('plans.store'), [])
            ->assertForbidden()
            ->assertJsonPath('reason', 'email_unverified');
    }

    public function test_exempt_routes_stay_reachable_while_unverified(): void
    {
        Notification::fake();
        $user = User::factory()->tourist()->unverified()->create();
        $token = $user->createToken('web')->plainTextToken;

        $this->withToken($token)->getJson(route('auth.me'))
            ->assertOk()
            ->assertJsonPath('data.email_verified', false);

        $this->withToken($token)->postJson(route('auth.verification.send'))->assertOk();
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->withToken($token)->postJson(route('auth.logout'))->assertNoContent();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_unverified_pending_provider_sees_the_email_rule_first(): void
    {
        $profile = ProviderProfile::factory()->pending()
            ->for(User::factory()->provider()->unverified())
            ->create();

        $this->actingAs($profile->user)->getJson(route('provider.services.index'))
            ->assertForbidden()
            ->assertJsonPath('reason', 'email_unverified');
    }

    public function test_verified_pending_provider_sees_the_review_status(): void
    {
        $profile = ProviderProfile::factory()->pending()->create();

        $this->actingAs($profile->user)->getJson(route('provider.profile.show'))->assertOk();

        $this->actingAs($profile->user)->getJson(route('provider.services.index'))
            ->assertForbidden()
            ->assertJsonPath('account_status', 'pending');
    }

    public function test_approved_provider_keeps_the_approval_while_unverified(): void
    {
        $profile = ProviderProfile::factory()
            ->for(User::factory()->provider()->unverified())
            ->create();

        $this->actingAs($profile->user)->getJson(route('provider.services.index'))
            ->assertForbidden()
            ->assertJsonPath('reason', 'email_unverified');

        $profile->user->markEmailAsVerified();

        $this->actingAs($profile->user->fresh())->getJson(route('provider.services.index'))->assertOk();
        $this->assertSame('approved', $profile->fresh()->account_status);
    }

    private function account(string $role, bool $verified): User
    {
        $state = $verified ? [] : ['email_verified_at' => null];

        if ($role === 'provider') {
            return ProviderProfile::factory()
                ->for(User::factory()->provider()->state($state))
                ->create()
                ->user;
        }

        return User::factory()->{$role}()->state($state)->create();
    }
}
