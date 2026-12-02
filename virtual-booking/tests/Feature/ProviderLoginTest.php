<?php

namespace Tests\Feature;

use App\Models\Provider;
use Database\Seeders\ProviderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProviderLoginTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'shared-password';

    protected function setUp(): void
    {
        parent::setUp();

        config(['providers.password' => self::PASSWORD]);
        $this->seed(ProviderSeeder::class);
    }

    private function login(string $slug, string $password = self::PASSWORD): TestResponse
    {
        return $this->post("/p/{$slug}/login", ['password' => $password]);
    }

    public function test_a_provider_page_shows_its_name_image_and_accent_color(): void
    {
        $this->get('/p/shifa-hospital')
            ->assertOk()
            ->assertSee('مشفى الشفاء الحديث')
            ->assertSee('images/providers/shifa-hospital.svg', false)
            ->assertSee('--accent: #0b6b57', false)
            ->assertSee('name="password"', false);
    }

    public function test_a_provider_without_an_image_gets_a_letter_logo(): void
    {
        Provider::where('slug', 'shifa-hospital')->update(['image' => null]);

        $this->get('/p/shifa-hospital')->assertOk()->assertDontSee('<img', false)->assertSee('class="logo"', false);
    }

    public function test_an_unknown_provider_page_is_not_found(): void
    {
        $this->get('/p/unknown')->assertNotFound();
        $this->post('/p/unknown/login', ['password' => self::PASSWORD])->assertNotFound();
    }

    public function test_the_right_password_logs_in_and_regenerates_the_session_id(): void
    {
        $this->get('/p/shifa-hospital');
        $before = session()->getId();

        $this->login('shifa-hospital')->assertRedirect('/p/shifa-hospital');

        $this->assertAuthenticatedAs(Provider::where('slug', 'shifa-hospital')->firstOrFail(), 'provider');
        $this->assertNotSame($before, session()->getId());
        $this->get('/p/shifa-hospital')->assertSee('تسجيل الخروج')->assertDontSee('name="password"', false);
    }

    public function test_a_wrong_or_missing_password_does_not_log_in(): void
    {
        $this->login('shifa-hospital', 'wrong')->assertSessionHasErrors('password');
        $this->login('shifa-hospital', '')->assertSessionHasErrors('password');

        $this->assertGuest('provider');
    }

    public function test_logging_in_at_another_provider_replaces_the_session(): void
    {
        $this->login('shifa-hospital');
        $this->login('sham-smile');

        $this->assertAuthenticatedAs(Provider::where('slug', 'sham-smile')->firstOrFail(), 'provider');
        $this->get('/p/shifa-hospital')->assertSee('name="password"', false)->assertDontSee('تسجيل الخروج');
    }

    public function test_a_visitor_logged_in_at_another_provider_sees_the_login_form(): void
    {
        $this->login('shifa-hospital');

        $this->get('/p/sham-smile')->assertOk()->assertSee('name="password"', false);
    }

    public function test_failed_attempts_are_limited_per_provider_and_address(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->login('shifa-hospital', 'wrong')->assertSessionHasErrors(['password' => 'كلمة المرور غير صحيحة.']);
        }

        $this->login('shifa-hospital', 'wrong')->assertSessionHasErrors('password');
        $this->assertStringContainsString('محاولات كثيرة', session('errors')->first('password'));

        $this->login('shifa-hospital')->assertSessionHasErrors('password');
        $this->assertGuest('provider');

        $this->login('sham-smile')->assertRedirect('/p/sham-smile');
        $this->assertAuthenticatedAs(Provider::where('slug', 'sham-smile')->firstOrFail(), 'provider');
    }

    public function test_a_successful_login_clears_the_failed_attempts(): void
    {
        foreach (range(1, 4) as $attempt) {
            $this->login('shifa-hospital', 'wrong');
        }

        $this->login('shifa-hospital')->assertRedirect();
        $this->post('/p/shifa-hospital/logout');

        foreach (range(1, 5) as $attempt) {
            $this->login('shifa-hospital', 'wrong')->assertSessionHasErrors(['password' => 'كلمة المرور غير صحيحة.']);
        }
    }

    public function test_logout_invalidates_the_session_and_regenerates_the_csrf_token(): void
    {
        $this->login('shifa-hospital');
        $tokenBefore = session()->token();
        $sessionBefore = session()->getId();

        $this->post('/p/shifa-hospital/logout')->assertRedirect('/p/shifa-hospital');

        $this->assertGuest('provider');
        $this->assertNotSame($tokenBefore, session()->token());
        $this->assertNotSame($sessionBefore, session()->getId());
    }
}
