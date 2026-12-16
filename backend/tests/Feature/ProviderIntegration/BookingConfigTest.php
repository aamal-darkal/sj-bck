<?php

namespace Tests\Feature\ProviderIntegration;

use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\ServiceBookingConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingConfigTest extends TestCase
{
    use RefreshDatabase;

    private ProviderProfile $provider;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = ProviderProfile::factory()->create();
        $this->service = Service::factory()->create(['provider_id' => $this->provider->id]);
    }

    private function payload(array $changes = []): array
    {
        return [
            'create_path' => '/services/double-room/bookings',
            'http_method' => 'POST',
            'request_fields' => ['customer_name', 'customer_email', 'customer_phone', 'start_date', 'end_date', 'persons'],
            'response_fields' => [['name' => 'confirmation_code', 'type' => 'string']],
            ...$changes,
        ];
    }

    private function save(array $changes = [], ?Service $service = null)
    {
        return $this->actingAs($this->provider->user)->putJson(route('provider.services.booking-config.update', $service ?? $this->service), $this->payload($changes));
    }

    public function test_a_provider_sets_how_a_service_is_booked_from_fixed_fields(): void
    {
        $this->actingAs($this->provider->user)->getJson(route('provider.services.booking-config.show', $this->service))->assertJsonPath('data', null);

        $this->save(['request_fields' => ['start_date', 'persons', 'customer_phone']])
            ->assertOk()
            ->assertJsonPath('data.request_fields', ['customer_phone', 'start_date', 'persons'])
            ->assertJsonPath('data.response_fields', [['name' => 'confirmation_code', 'type' => 'string']]);

        $config = $this->service->bookingConfig()->first();
        $this->assertSame(['customer_phone' => 'string', 'start_date' => 'date', 'persons' => 'integer'], $config->request_schema);
        $this->assertSame(['reference' => 'string', 'status' => 'string', 'confirmation_code' => 'string'], $config->response_schema);
    }

    public function test_fields_outside_the_fixed_list_and_bad_extra_fields_are_refused(): void
    {
        $this->save([
            'http_method' => 'GET',
            'create_path' => 'services/x',
            'request_fields' => ['start_date', 'passport_number', 'start_date'],
            'response_fields' => [['name' => 'status', 'type' => 'string'], ['name' => 'Bad Name', 'type' => 'object']],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'http_method',
                'create_path',
                'request_fields.1',
                'request_fields.2',
                'response_fields.0.name' => 'الحقلان reference و status مطلوبان دائماً ولا حاجة لإضافتهما.',
                'response_fields.1.name',
                'response_fields.1.type',
            ]);

        $this->save(['request_fields' => []])->assertJsonValidationErrors('request_fields');
    }

    public function test_a_service_is_bookable_once_both_the_integration_and_its_settings_exist(): void
    {
        $bookable = fn () => collect($this->actingAs($this->provider->user)->getJson(route('provider.services.index'))->json('data'))->firstWhere('id', $this->service->id)['bookable'];

        $this->assertFalse($bookable());
        $this->save()->assertOk();
        $this->assertFalse($bookable());

        $this->actingAs($this->provider->user)->putJson(route('provider.integration.update'), [
            'base_url' => 'https://booking.example.com',
            'status_path' => '/bookings/{reference}',
            'status_method' => 'GET',
            'auth_token' => 'secret',
        ])->assertOk();
        $this->assertTrue($bookable());

        $this->actingAs($this->provider->user)->deleteJson(route('provider.services.booking-config.destroy', $this->service))->assertNoContent();
        $this->assertFalse($bookable());
    }

    public function test_providers_reach_only_their_own_services(): void
    {
        $other = Service::factory()->create();

        $this->save(service: $other)->assertNotFound();
        $this->actingAs($this->provider->user)->getJson(route('provider.services.booking-config.show', $other))->assertNotFound();
        $this->actingAs($this->provider->user)->deleteJson(route('provider.services.booking-config.destroy', $other))->assertNotFound();
    }

    public function test_a_provider_defines_extra_booking_fields_and_may_change_them_freely(): void
    {
        $fields = [
            ['key' => 'room_type', 'label' => 'نوع الغرفة', 'type' => 'select', 'required' => true, 'options' => ['single', 'double']],
            ['key' => 'notes', 'label' => 'ملاحظات', 'type' => 'text', 'required' => false],
        ];

        $this->save(['booking_fields' => $fields])->assertOk()->assertJsonPath('data.booking_fields', $fields);
        $this->assertSame($fields, $this->service->bookingConfig()->first()->booking_fields);

        $this->save(['booking_fields' => [['key' => 'guests_age', 'label' => 'العمر', 'type' => 'number', 'required' => true]]])
            ->assertOk()
            ->assertJsonPath('data.booking_fields.0.key', 'guests_age');

        $this->save(['booking_fields' => []])->assertOk()->assertJsonPath('data.booking_fields', []);
    }

    public function test_a_config_without_extra_fields_still_works(): void
    {
        $this->save()->assertOk()->assertJsonPath('data.booking_fields', []);
    }

    public function test_bad_booking_fields_are_refused(): void
    {
        $this->save(['booking_fields' => [
            ['key' => 'persons', 'label' => 'x', 'type' => 'text', 'required' => true],
            ['key' => 'status', 'label' => 'x', 'type' => 'text', 'required' => true],
            ['key' => 'Bad Key', 'label' => 'x', 'type' => 'text', 'required' => true],
            ['key' => 'a', 'label' => 'x', 'type' => 'file', 'required' => true],
            ['key' => 'b', 'label' => 'x', 'type' => 'select', 'required' => true],
            ['key' => 'a', 'label' => 'x', 'type' => 'text', 'required' => 'maybe'],
        ]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'booking_fields.0.key' => 'هذا المفتاح تستخدمه المنصة، اختر مفتاحاً آخر.',
                'booking_fields.1.key',
                'booking_fields.2.key',
                'booking_fields.3.type',
                'booking_fields.4.options',
                'booking_fields.5.key',
                'booking_fields.5.required',
            ]);
    }

    public function test_booking_fields_have_a_ceiling_on_their_number_and_options(): void
    {
        $tooMany = collect(range(1, ServiceBookingConfig::MAX_BOOKING_FIELDS + 1))
            ->map(fn (int $number): array => ['key' => "field_{$number}", 'label' => 'x', 'type' => 'text', 'required' => false])
            ->all();

        $this->save(['booking_fields' => $tooMany])->assertJsonValidationErrors('booking_fields');

        $options = array_map(fn (int $number): string => "option {$number}", range(1, ServiceBookingConfig::MAX_BOOKING_FIELD_OPTIONS + 1));

        $this->save(['booking_fields' => [['key' => 'size', 'label' => 'x', 'type' => 'select', 'required' => true, 'options' => $options]]])
            ->assertJsonValidationErrors('booking_fields.0.options');
    }
}
