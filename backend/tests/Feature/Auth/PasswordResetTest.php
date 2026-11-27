<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_points_to_the_frontend(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->postJson(route('auth.password.email'), ['email' => $user->email])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $url = $notification->toMail($user)->actionUrl;

            return str_starts_with($url, config('app.frontend_url').'/reset-password?token=');
        });
    }

    public function test_unknown_email_gets_the_same_response(): void
    {
        $this->postJson(route('auth.password.email'), ['email' => 'nobody@example.com'])->assertOk();
    }

    public function test_password_can_be_reset_and_old_tokens_are_revoked(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $user->createToken('web');

        $this->postJson(route('auth.password.email'), ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $this->postJson(route('auth.password.store'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'newsecret123',
                'password_confirmation' => 'newsecret123',
            ])->assertOk();

            return true;
        });

        $this->assertTrue(Hash::check('newsecret123', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_invalid_reset_token_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->postJson(route('auth.password.store'), [
            'token' => 'invalid-token',
            'email' => $user->email,
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }
}
