<?php

namespace Tests\Feature\Auth;

use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_log_in_and_use_the_token(): void
    {
        $user = User::factory()->tourist()->create();

        $token = $this->postJson(route('auth.login'), ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->json('token');

        $this->withToken($token)->getJson(route('auth.me'))
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->postJson(route('auth.login'), ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_blocked_user_cannot_log_in(): void
    {
        $user = User::factory()->create(['status' => 'blocked']);

        $this->postJson(route('auth.login'), ['email' => $user->email, 'password' => 'password'])
            ->assertForbidden();

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_blocked_user_cannot_use_an_existing_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('web')->plainTextToken;
        $user->forceFill(['status' => 'blocked'])->save();

        $this->withToken($token)->getJson(route('auth.me'))->assertForbidden();
    }

    public function test_pending_provider_can_log_in_and_sees_the_review_status(): void
    {
        $profile = ProviderProfile::factory()->pending()->create();

        $this->postJson(route('auth.login'), ['email' => $profile->user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.role', 'provider')
            ->assertJsonPath('data.provider.account_status', 'pending')
            ->assertJsonPath('data.provider.latitude', $profile->latitude);
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('web')->plainTextToken;

        $this->withToken($token)->postJson(route('auth.logout'))->assertNoContent();

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_guest_cannot_access_me(): void
    {
        $this->getJson(route('auth.me'))->assertUnauthorized();
    }
}
