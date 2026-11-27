<?php

namespace Tests\Feature\ProviderIntegration;

use App\Models\Booking;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IntegrationSettingsTest extends TestCase
{
    use RefreshDatabase;

    private ProviderProfile $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = ProviderProfile::factory()->create();
    }

    private function payload(array $changes = []): array
    {
        return [
            'base_url' => 'https://booking.example.com/api/',
            'status_path' => '/bookings/{reference}',
            'status_method' => 'GET',
            'cancel_path' => '/bookings/{reference}/cancel',
            'cancel_method' => 'POST',
            'auth_token' => 'first-secret-token',
            ...$changes,
        ];
    }

    private function save(array $changes = [])
    {
        return $this->actingAs($this->provider->user)->putJson(route('provider.integration.update'), $this->payload($changes));
    }

    public function test_a_provider_saves_the_integration_and_the_token_is_never_returned(): void
    {
        $this->actingAs($this->provider->user)->getJson(route('provider.integration.show'))->assertOk()->assertJsonPath('data', null);

        $this->save()
            ->assertOk()
            ->assertJsonPath('data.base_url', 'https://booking.example.com/api')
            ->assertJsonPath('data.has_token', true)
            ->assertJsonPath('meta.warning', null)
            ->assertJsonMissingPath('data.auth_token')
            ->assertDontSee('first-secret-token');

        $stored = DB::table('provider_integrations')->where('provider_id', $this->provider->id)->value('auth_token');
        $this->assertNotSame('first-secret-token', $stored, 'stored encrypted');
        $this->assertSame('first-secret-token', $this->provider->integration()->first()->auth_token);

        $this->actingAs($this->provider->user)->getJson(route('provider.integration.show'))
            ->assertJsonPath('data.status_path', '/bookings/{reference}')
            ->assertDontSee('first-secret-token');
    }

    public function test_an_empty_token_keeps_the_saved_one_and_a_new_token_replaces_it(): void
    {
        $this->save();

        $this->save(['auth_token' => null, 'status_method' => 'POST'])->assertOk()->assertJsonPath('data.status_method', 'POST');
        $this->assertSame('first-secret-token', $this->provider->integration()->first()->auth_token);

        $this->save(['auth_token' => 'rotated-token'])->assertOk();
        $this->assertSame('rotated-token', $this->provider->integration()->first()->auth_token);
    }

    public function test_the_token_is_kept_replaced_or_removed_only_on_request(): void
    {
        $this->save();
        $token = fn () => $this->provider->integration()->first()->auth_token;

        foreach ([['auth_token' => null], ['auth_token' => ''], ['auth_token' => null, 'remove_token' => false]] as $untouched) {
            $this->save($untouched)->assertOk()->assertJsonPath('data.has_token', true);
            $this->assertSame('first-secret-token', $token(), 'an empty or missing token keeps the saved one');
        }
        $payload = $this->payload();
        unset($payload['auth_token']);
        $this->actingAs($this->provider->user)->putJson(route('provider.integration.update'), $payload)->assertOk();
        $this->assertSame('first-secret-token', $token());

        $this->save(['auth_token' => 'replaced-token'])->assertOk()->assertJsonPath('data.has_token', true)->assertDontSee('replaced-token');
        $this->assertSame('replaced-token', $token());

        $this->save(['auth_token' => 'another-token', 'remove_token' => true])
            ->assertJsonValidationErrors(['auth_token' => 'لا يمكن إدخال رمز جديد وإزالة الرمز في الطلب نفسه.']);
        $this->assertSame('replaced-token', $token());

        $this->save(['auth_token' => null, 'remove_token' => true])
            ->assertOk()
            ->assertJsonPath('data.has_token', false)
            ->assertJsonPath('data.base_url', 'https://booking.example.com/api')
            ->assertDontSee('replaced-token');
        $this->assertNull($token());
        $this->assertNull(DB::table('provider_integrations')->where('provider_id', $this->provider->id)->value('auth_token'));

        $this->actingAs($this->provider->user)->getJson(route('provider.integration.show'))->assertJsonPath('data.has_token', false);
        $this->save(['auth_token' => null])->assertOk()->assertJsonPath('data.has_token', false);

        Http::fake(['*' => Http::response([], 404)]);
        $this->actingAs($this->provider->user)->postJson(route('provider.integration.test'))->assertOk();
        $this->assertFalse(Http::recorded()->first()[0]->hasHeader('Authorization'), 'no token, no Authorization header');

        $this->save(['auth_token' => 'new-token'])->assertOk()->assertJsonPath('data.has_token', true);
        $this->assertSame('new-token', $token());
    }

    public function test_an_integration_can_be_created_without_a_token(): void
    {
        Http::fake(['*' => Http::response([], 404)]);

        $this->save(['auth_token' => null])
            ->assertOk()
            ->assertJsonPath('data.has_token', false)
            ->assertJsonPath('data.base_url', 'https://booking.example.com/api');
        $this->assertNull($this->provider->integration()->first()->auth_token);

        $this->actingAs($this->provider->user)->postJson(route('provider.integration.test'))->assertOk()->assertJsonPath('data.ok', true);
        $this->assertFalse(Http::recorded()->first()[0]->hasHeader('Authorization'));
    }

    public function test_the_settings_are_validated(): void
    {

        $this->save([
            'base_url' => 'ftp://booking.example.com',
            'status_path' => '/bookings/status',
            'status_method' => 'DELETE',
            'cancel_path' => 'bookings/{reference}',
            'cancel_method' => 'GET',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'base_url' => 'أدخل عنواناً يبدأ بـ http:// أو https://.',
                'status_path' => 'يجب أن يحتوي المسار على {reference} مكان رقم الحجز.',
                'status_method',
                'cancel_path',
                'cancel_method',
            ]);

        $this->save(['cancel_path' => null, 'cancel_method' => null])->assertOk()->assertJsonPath('data.cancel_path', null);
    }

    public function test_internal_addresses_are_refused_unless_allowed_for_local_development(): void
    {
        foreach (['http://127.0.0.1:8001', 'http://localhost/api', 'http://10.0.0.5', 'http://192.168.1.20', 'http://169.254.169.254', 'http://[::1]:8001'] as $url) {
            $this->save(['base_url' => $url])->assertJsonValidationErrors(['base_url' => 'لا يُقبل عنوان داخلي أو محلي؛ أدخل العنوان العام لنظام الحجز.']);
        }

        config(['services.booking.allow_private_hosts' => true]);
        $this->save(['base_url' => 'http://127.0.0.1:8001/providers/beit-alward'])->assertOk();
    }

    public function test_changing_the_base_url_with_active_bookings_is_saved_with_a_warning(): void
    {
        $this->save();
        $service = Service::factory()->create(['provider_id' => $this->provider->id]);
        Booking::factory()->withStatus('pending')->create(['service_id' => $service->id]);

        $this->save(['auth_token' => null])->assertOk()->assertJsonPath('meta.warning', null);
        $this->save(['auth_token' => null, 'base_url' => 'https://new.example.com'])
            ->assertOk()
            ->assertJsonPath('data.base_url', 'https://new.example.com')
            ->assertJsonPath('meta.warning', 'تغيّر العنوان الأساسي ولديك حجوزات قائمة؛ ستُتابَع حالتها وإلغاؤها على العنوان الجديد.');
    }

    public function test_the_integration_cannot_be_removed_while_bookings_still_need_it(): void
    {
        $this->save();
        $service = Service::factory()->create(['provider_id' => $this->provider->id]);
        $booking = Booking::factory()->withStatus('confirmed')->create(['service_id' => $service->id]);

        $this->actingAs($this->provider->user)->deleteJson(route('provider.integration.destroy'))
            ->assertConflict()
            ->assertJsonPath('message', 'لديك حجوزات قائمة تحتاج إلى ربط الحجز لمتابعتها؛ لا يمكن حذفه الآن.');

        $booking->update(['status' => 'cancelled']);
        $this->actingAs($this->provider->user)->deleteJson(route('provider.integration.destroy'))->assertNoContent();
        $this->assertNull($this->provider->integration()->first());
    }

    public function test_the_connection_test_explains_each_outcome(): void
    {
        $this->actingAs($this->provider->user)->postJson(route('provider.integration.test'))->assertNotFound();
        $this->save();

        $answers = [
            [Http::response(['message' => 'Booking not found.'], 404), true, 'تم الوصول إلى نظام الحجز وقُبل رمز المصادقة.'],
            [Http::response(['message' => 'Invalid token.'], 401), false, 'وصلنا إلى نظام الحجز لكنه رفض رمز المصادقة.'],
            [Http::response([], 503), false, 'نظام الحجز يعاني من خطأ (HTTP 503). حاول لاحقاً.'],
            [Http::response([], 405), false, 'ردّ نظام الحجز بحالة غير متوقعة (HTTP 405). تحقّق من مسار الاستعلام وطريقته.'],
            [null, false, 'تعذّر الوصول إلى نظام الحجز. تحقّق من العنوان الأساسي وأن النظام يعمل.'],
        ];
        $current = null;
        Http::fake(function () use (&$current) {
            return $current ?? throw new ConnectionException('Connection refused');
        });

        foreach ($answers as [$answer, $ok, $message]) {
            $current = $answer;
            $this->actingAs($this->provider->user)->postJson(route('provider.integration.test'))
                ->assertOk()
                ->assertJsonPath('data.ok', $ok)
                ->assertJsonPath('data.message', $message);
        }

        $request = Http::recorded()->first()[0];
        $this->assertSame('https://booking.example.com/api/bookings/connection-test', $request->url());
        $this->assertSame('Bearer first-secret-token', $request->header('Authorization')[0]);
    }

    public function test_the_connection_test_is_limited_to_ten_a_minute_for_each_provider(): void
    {
        Http::fake(['*' => Http::response([], 404)]);
        $this->save();
        $other = ProviderProfile::factory()->create();
        $this->actingAs($other->user)->putJson(route('provider.integration.update'), $this->payload())->assertOk();

        for ($i = 1; $i <= 10; $i++) {
            $this->actingAs($this->provider->user)->postJson(route('provider.integration.test'))->assertOk();
        }

        $this->actingAs($this->provider->user)->postJson(route('provider.integration.test'))->assertTooManyRequests();
        $this->actingAs($other->user)->postJson(route('provider.integration.test'))->assertOk();

        $this->travel(61)->seconds();
        $this->actingAs($this->provider->user)->postJson(route('provider.integration.test'))->assertOk();
    }

    public function test_only_approved_providers_reach_the_settings(): void
    {
        $this->putJson(route('provider.integration.update'), $this->payload())->assertUnauthorized();
        $pending = ProviderProfile::factory()->pending()->create();

        $this->actingAs($pending->user)->getJson(route('provider.integration.show'))->assertForbidden();
        $this->actingAs(User::factory()->tourist()->create())->putJson(route('provider.integration.update'), $this->payload())->assertForbidden();
    }
}
