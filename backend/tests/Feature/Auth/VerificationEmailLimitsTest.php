<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\VerificationEmailSender;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;

class VerificationEmailLimitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejected_email_changes_send_nothing_and_do_not_count(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->unverified()->create(['email' => 'typo@example.com']);

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'not-an-email'])->assertUnprocessable();
        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'taken@example.com'])->assertUnprocessable();
        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'typo@example.com'])->assertUnprocessable();

        Notification::assertNothingSent();
        $this->assertSame(0, RateLimiter::attempts(VerificationEmailSender::minuteKey($user)));

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'sara@example.com'])->assertOk();
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    }

    public function test_resend_by_a_verified_account_does_not_count(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('auth.verification.send'))->assertOk();

        Notification::assertNothingSent();
        $this->assertSame(0, RateLimiter::attempts(VerificationEmailSender::hourKey($user)));
    }

    public function test_repeated_rejected_attempts_are_throttled_per_minute(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'bad'])->assertUnprocessable();
        }

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'sara@example.com'])
            ->assertTooManyRequests()
            ->assertJsonPath('reason', 'too_many_attempts')
            ->assertJsonPath('message', 'محاولات كثيرة لتغيير البريد. حاول مجدداً بعد دقيقة.');

        $this->travel(61)->seconds();

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'sara@example.com'])->assertOk();
    }

    public function test_repeated_rejected_attempts_are_throttled_per_hour(): void
    {
        $user = User::factory()->unverified()->create();

        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'bad'])->assertUnprocessable();

            if ($attempt % 10 === 0) {
                $this->travel(61)->seconds();
            }
        }

        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'bad'])
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'محاولات كثيرة لتغيير البريد. حاول مجدداً بعد ساعة.');
    }

    public function test_a_send_already_in_progress_blocks_a_concurrent_one(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $lock = Cache::lock(VerificationEmailSender::lockKey($user), 30);
        $this->assertTrue($lock->get());

        $this->actingAs($user)->postJson(route('auth.verification.send'))
            ->assertTooManyRequests()
            ->assertJsonPath('reason', 'verification_throttled');
        $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'sara@example.com'])
            ->assertTooManyRequests();

        Notification::assertNothingSent();
        $this->assertNotSame('sara@example.com', $user->fresh()->email);

        $lock->release();

        $this->actingAs($user)->postJson(route('auth.verification.send'))->assertOk();
        Notification::assertSentToTimes($user, VerifyEmail::class, 1);
    }

    public function test_a_failed_send_counts_nothing_and_keeps_the_old_email(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'typo@example.com']);
        Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('mail server down'));

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($user)->putJson(route('auth.email.update'), ['email' => 'sara@example.com']);
            $this->fail('The failed send should reach the caller.');
        } catch (RuntimeException $exception) {
            $this->assertSame('mail server down', $exception->getMessage());
        }

        $this->assertSame('typo@example.com', $user->fresh()->email);
        $this->assertSame(0, RateLimiter::attempts(VerificationEmailSender::minuteKey($user)));
        $this->assertTrue(Cache::lock(VerificationEmailSender::lockKey($user), 1)->get());
    }

    public function test_the_lock_is_released_after_a_refusal(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->postJson(route('auth.verification.send'))->assertOk();
        $this->actingAs($user)->postJson(route('auth.verification.send'))->assertTooManyRequests();

        $this->assertTrue(Cache::lock(VerificationEmailSender::lockKey($user), 1)->get());
    }
}
