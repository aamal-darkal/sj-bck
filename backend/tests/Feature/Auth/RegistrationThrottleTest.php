<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_is_limited_to_five_a_minute_per_ip(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson(route('auth.register'), [])->assertUnprocessable();
        }

        $this->postJson(route('auth.register'), [])
            ->assertTooManyRequests()
            ->assertJsonPath('reason', 'too_many_attempts')
            ->assertJsonPath('message', 'محاولات تسجيل كثيرة من هذا الجهاز. حاول مجدداً بعد دقيقة.');

        $this->travel(61)->seconds();

        $this->postJson(route('auth.register'), [])->assertUnprocessable();
    }

    public function test_both_register_endpoints_share_the_limit(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson(route('auth.register'), [])->assertUnprocessable();
        }

        $this->postJson(route('auth.register.provider'), [])->assertTooManyRequests();
    }

    public function test_registration_is_limited_to_thirty_an_hour_per_ip(): void
    {
        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->postJson(route('auth.register.provider'), [])->assertUnprocessable();

            if ($attempt % 5 === 0) {
                $this->travel(61)->seconds();
            }
        }

        $this->postJson(route('auth.register'), [])
            ->assertTooManyRequests()
            ->assertJsonPath('message', 'محاولات تسجيل كثيرة من هذا الجهاز. حاول مجدداً بعد ساعة.');
    }

    public function test_the_limit_is_counted_per_ip(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson(route('auth.register'), [])->assertUnprocessable();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->postJson(route('auth.register'), [])
            ->assertUnprocessable();
    }
}
