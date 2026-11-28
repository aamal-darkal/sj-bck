<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_link_verifies_the_email_and_redirects_to_the_frontend(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->get($url)->assertRedirect(config('app.frontend_url').'/email-verified');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_link_with_a_wrong_hash_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1('other@example.com'),
        ]);

        $this->get($url)->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_unsigned_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();

        $this->getJson(route('verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]))
            ->assertForbidden();
    }

    public function test_user_can_request_a_new_verification_link(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->postJson(route('auth.verification.send'))->assertOk();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_resend_is_limited_to_one_a_minute(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->postJson(route('auth.verification.send'))->assertOk();
        $this->actingAs($user)->postJson(route('auth.verification.send'))
            ->assertTooManyRequests()
            ->assertJsonPath('reason', 'verification_throttled')
            ->assertJsonPath('message', 'يمكنك طلب رابط تأكيد جديد بعد دقيقة.');

        $this->travel(61)->seconds();

        $this->actingAs($user)->postJson(route('auth.verification.send'))->assertOk();
        Notification::assertSentToTimes($user, VerifyEmail::class, 2);
    }

    public function test_resend_is_limited_to_six_an_hour(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        for ($sent = 1; $sent <= 6; $sent++) {
            $this->actingAs($user)->postJson(route('auth.verification.send'))->assertOk();
            $this->travel(61)->seconds();
        }

        $this->actingAs($user)->postJson(route('auth.verification.send'))
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'طلبت روابط تأكيد كثيرة. حاول مجدداً بعد ساعة.');

        $this->travel(1)->hours();

        $this->actingAs($user)->postJson(route('auth.verification.send'))->assertOk();
        Notification::assertSentToTimes($user, VerifyEmail::class, 7);
    }

    public function test_resend_limits_are_counted_per_account(): void
    {
        Notification::fake();
        $first = User::factory()->unverified()->create();
        $second = User::factory()->unverified()->create();

        $this->actingAs($first)->postJson(route('auth.verification.send'))->assertOk();
        $this->actingAs($second)->postJson(route('auth.verification.send'))->assertOk();
    }
}
