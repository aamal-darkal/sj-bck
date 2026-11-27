<?php

namespace Tests\Feature\ProviderIntegration;

use App\Models\ProviderProfile;
use App\Models\Service;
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
}
