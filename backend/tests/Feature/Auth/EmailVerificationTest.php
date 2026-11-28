<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.frontend_url' => 'https://app.example.test']);
    }

    public function test_signed_link_verifies_the_email_for_a_guest(): void
    {
        Event::fake([Verified::class]);
        $user = User::factory()->unverified()->create();

        $this->assertGuest();
        $this->get($this->link($user))->assertRedirect('https://app.example.test/email-verified?status=success');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);
    }

    public function test_the_mailed_link_verifies_the_email(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $user->sendEmailVerificationNotification();

        $this->get($this->mailedLink($user))->assertRedirect('https://app.example.test/email-verified?status=success');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_verified_account_gets_already_only_with_a_valid_link(): void
    {
        $user = User::factory()->create();

        $this->get($this->link($user))->assertRedirect('https://app.example.test/email-verified?status=already');
        $this->get($this->link($user, hash: sha1('other@example.com')))
            ->assertRedirect('https://app.example.test/email-verified?status=invalid');
    }

    public function test_link_with_a_wrong_hash_is_invalid(): void
    {
        $user = User::factory()->unverified()->create();

        $this->get($this->link($user, hash: sha1('other@example.com')))
            ->assertRedirect('https://app.example.test/email-verified?status=invalid');

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_unsigned_link_is_invalid(): void
    {
        $user = User::factory()->unverified()->create();

        $this->get(route('verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]))
            ->assertRedirect('https://app.example.test/email-verified?status=invalid');

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_expired_link_is_invalid(): void
    {
        $user = User::factory()->unverified()->create();
        $link = $this->link($user);

        $this->travel(61)->minutes();

        $this->get($link)->assertRedirect('https://app.example.test/email-verified?status=invalid');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_link_cannot_verify_another_account(): void
    {
        $owner = User::factory()->unverified()->create();
        $victim = User::factory()->unverified()->create();
        $tampered = str_replace("/verify/{$owner->id}/", "/verify/{$victim->id}/", $this->link($owner));

        $this->get($tampered)->assertRedirect('https://app.example.test/email-verified?status=invalid');

        $this->assertFalse($victim->fresh()->hasVerifiedEmail());
        $this->assertFalse($owner->fresh()->hasVerifiedEmail());
    }

    public function test_signed_link_for_a_missing_account_is_invalid_not_404(): void
    {
        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => 999999, 'hash' => sha1('ghost@example.com')]);

        $this->get($link)->assertRedirect('https://app.example.test/email-verified?status=invalid');
    }

    public function test_verify_link_keeps_its_throttle(): void
    {
        $user = User::factory()->unverified()->create();
        $link = $this->link($user, hash: sha1('other@example.com'));

        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->get($link)->assertRedirect();
        }

        $this->get($link)->assertTooManyRequests();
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

    private function link(User $user, ?string $hash = null): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => $hash ?? sha1($user->email),
        ]);
    }

    private function mailedLink(User $user): string
    {
        $link = null;

        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user, &$link): bool {
            $link = $notification->toMail($user)->actionUrl;

            return true;
        });

        return $link;
    }
}
