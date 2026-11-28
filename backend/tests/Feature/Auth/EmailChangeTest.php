<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailChangeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        config(['app.frontend_url' => 'https://app.example.test']);
    }

    public function test_unverified_account_can_correct_its_email(): void
    {
        $user = User::factory()->tourist()->unverified()->create(['email' => 'typo@example.com']);

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'sara@example.com'])
            ->assertOk()
            ->assertJsonPath('data.email', 'sara@example.com')
            ->assertJsonPath('data.email_verified', false)
            ->assertJsonPath('message', 'تم تغيير البريد الإلكتروني، وأرسلنا رابط التأكيد إلى العنوان الجديد.');

        $this->assertSame('sara@example.com', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_the_new_link_goes_to_the_new_address_and_verifies_it(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'typo@example.com']);

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'sara@example.com'])->assertOk();

        $link = null;
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification, array $channels, User $notifiable) use (&$link): bool {
            $link = $notification->toMail($notifiable)->actionUrl;

            return $notifiable->routeNotificationFor('mail') === 'sara@example.com';
        });

        $this->get($link)->assertRedirect('https://app.example.test/email-verified?status=success');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_the_link_sent_to_the_old_address_stops_working(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'typo@example.com']);
        $oldLink = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1('typo@example.com'),
        ]);

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'sara@example.com'])->assertOk();

        $this->get($oldLink)->assertRedirect('https://app.example.test/email-verified?status=invalid');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verified_account_cannot_change_its_email(): void
    {
        $user = User::factory()->create(['email' => 'sara@example.com']);

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'other@example.com'])
            ->assertForbidden()
            ->assertJsonPath('message', 'بريدك الإلكتروني مؤكد، ولا يمكن تغييره.');

        $this->assertSame('sara@example.com', $user->fresh()->email);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Notification::assertNothingSent();
    }

    public function test_email_taken_by_another_account_is_refused(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->unverified()->create(['email' => 'typo@example.com']);

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'taken@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'البريد الإلكتروني']);

        $this->assertSame('typo@example.com', $user->fresh()->email);
        Notification::assertNothingSent();
    }

    public function test_invalid_or_unchanged_email_is_refused(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'typo@example.com']);

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'not-an-email'])
            ->assertJsonValidationErrors('email');

        $this->travel(61)->seconds();

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'typo@example.com'])
            ->assertJsonValidationErrors(['email' => 'هذا هو بريدك الحالي.']);
    }

    public function test_changing_the_email_shares_the_resend_limits(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'first@example.com'])->assertOk();

        $this->actingAs($user)->postJson(route('auth.verification.send'))
            ->assertTooManyRequests()
            ->assertJsonPath('reason', 'verification_throttled');
        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'second@example.com'])
            ->assertTooManyRequests();

        for ($sent = 2; $sent <= 6; $sent++) {
            $this->travel(61)->seconds();
            $this->actingAs($user)->postJson(route('auth.verification.send'))->assertOk();
        }

        $this->travel(61)->seconds();

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'third@example.com'])
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'طلبت روابط تأكيد كثيرة. حاول مجدداً بعد ساعة.');
        $this->assertSame('first@example.com', $user->fresh()->email);
    }

    public function test_guest_cannot_change_an_email(): void
    {
        $this->putJson(route('auth.email.update'), ['email' => 'sara@example.com'])->assertUnauthorized();
    }

    public function test_any_email_change_resets_the_verification(): void
    {
        $user = User::factory()->create(['email' => 'sara@example.com']);

        $user->update(['email' => 'new@example.com']);

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_saving_other_fields_keeps_the_verification(): void
    {
        $user = User::factory()->create();

        $user->update(['name' => 'اسم جديد']);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_changing_the_email_drops_pending_password_resets_of_the_old_address(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'typo@example.com']);
        $token = Password::createToken($user);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'typo@example.com']);

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'sara@example.com'])->assertOk();

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'typo@example.com']);

        $newcomer = User::factory()->create(['email' => 'typo@example.com']);

        $this->postJson(route('auth.password.store'), [
            'token' => $token,
            'email' => 'typo@example.com',
            'password' => 'new-password1',
            'password_confirmation' => 'new-password1',
        ])->assertUnprocessable();

        $this->assertTrue(Hash::check('password', $newcomer->fresh()->password));
    }

    public function test_other_password_resets_are_kept(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'typo@example.com']);
        $other = User::factory()->create(['email' => 'other@example.com']);
        Password::createToken($other);

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'sara@example.com'])->assertOk();

        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'other@example.com']);
    }
}
