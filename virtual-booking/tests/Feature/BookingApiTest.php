<?php

namespace Tests\Feature;

use App\Models\ProviderBooking;
use Database\Seeders\ProviderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BookingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProviderSeeder::class);
    }

    private function payload(array $changes = []): array
    {
        return [
            'customer_name' => 'سارة الأحمد',
            'customer_email' => 'sara@example.com',
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-04',
            'persons' => 2,
            ...$changes,
        ];
    }

    private function create(string $key = 'key-1', array $changes = [], string $provider = 'beit-alward', ?string $token = null): TestResponse
    {
        return $this->withHeaders(['Authorization' => 'Bearer '.($token ?? "vbp-demo-{$provider}"), 'Idempotency-Key' => $key])
            ->postJson("/providers/{$provider}/services/double-room/bookings", $this->payload($changes));
    }

    public function test_a_provider_receives_a_booking_and_returns_a_reference(): void
    {
        $reference = $this->create()->assertCreated()->assertJsonPath('status', 'pending')->json('reference');

        $this->assertDatabaseHas('provider_bookings', ['reference' => $reference, 'provider_code' => 'beit-alward', 'service_code' => 'double-room', 'persons' => 2]);
    }

    public function test_the_customer_phone_is_optional(): void
    {
        $withPhone = $this->create('key-1', ['customer_phone' => '+963 944 123 456'])->assertCreated()->json('reference');
        $this->create('key-2')->assertCreated();

        $this->assertSame('+963 944 123 456', ProviderBooking::where('reference', $withPhone)->value('customer_phone'));
        $this->post('/p/beit-alward/login', ['password' => ProviderSeeder::PASSWORD]);
        $this->get('/p/beit-alward')->assertSee('+963 944 123 456');
    }

    public function test_the_extra_fields_of_a_provider_are_kept_and_shown_on_its_page(): void
    {
        $reference = $this->create('key-1', ['room_type' => 'double', 'guests_age' => 7, 'wants_breakfast' => true])->assertCreated()->json('reference');
        $this->create('key-2')->assertCreated();

        $this->assertSame(['room_type' => 'double', 'guests_age' => 7, 'wants_breakfast' => true], ProviderBooking::where('reference', $reference)->sole()->extra);
        $this->assertNull(ProviderBooking::where('reference', '!=', $reference)->sole()->extra);

        $this->post('/p/beit-alward/login', ['password' => ProviderSeeder::PASSWORD]);
        $this->get('/p/beit-alward')->assertSee('room_type: double', false)->assertSee('wants_breakfast: yes', false);
    }

    public function test_invalid_extra_fields_are_refused(): void
    {
        $this->create('key-1', ['Bad Key' => 'x'])->assertUnprocessable()->assertJsonValidationErrors('Bad Key');
        $this->create('key-2', ['nested' => ['a' => 1]])->assertUnprocessable()->assertJsonValidationErrors('nested');
        $this->create('key-3', ['notes' => str_repeat('a', 501)])->assertUnprocessable()->assertJsonValidationErrors('notes');
        $this->create('key-4', collect(range(1, 11))->mapWithKeys(fn (int $number): array => ["field_{$number}" => 'x'])->all())
            ->assertUnprocessable()->assertJsonValidationErrors('extra');

        $this->assertSame(0, ProviderBooking::count());
    }

    public function test_a_repeated_idempotency_key_returns_the_same_booking(): void
    {
        $first = $this->create()->assertCreated()->json('reference');

        $this->create()->assertOk()->assertJsonPath('reference', $first);
        $this->assertSame(1, ProviderBooking::count());

        $this->create('key-1', ['persons' => 3])->assertUnprocessable();
        $this->assertNotSame($first, $this->create('key-2')->assertCreated()->json('reference'));
    }

    public function test_the_same_key_at_another_provider_is_a_different_booking(): void
    {
        $this->create('key-1');
        $this->create('key-1', provider: 'shifa-hospital')->assertCreated();

        $this->assertSame(2, ProviderBooking::count());
    }

    public function test_requests_need_the_provider_token_and_an_idempotency_key(): void
    {
        $this->create(token: 'vbp-demo-shifa-hospital')->assertUnauthorized();
        $this->create(provider: 'unknown')->assertNotFound();

        $this->flushHeaders()
            ->withToken('vbp-demo-beit-alward')
            ->postJson('/providers/beit-alward/services/double-room/bookings', $this->payload())
            ->assertBadRequest();

        $this->create('key-1', ['end_date' => '2027-01-01', 'customer_email' => 'x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_date', 'customer_email']);
    }

    public function test_status_and_cancel_are_scoped_to_the_provider(): void
    {
        $booking = ProviderBooking::factory()->create(['status' => 'confirmed']);

        $this->withToken('vbp-demo-beit-alward')->getJson("/providers/beit-alward/bookings/{$booking->reference}")
            ->assertOk()
            ->assertExactJson(['reference' => $booking->reference, 'status' => 'confirmed']);

        $this->withToken('vbp-demo-shifa-hospital')->getJson("/providers/shifa-hospital/bookings/{$booking->reference}")->assertNotFound();

        $this->withToken('vbp-demo-beit-alward')->postJson("/providers/beit-alward/bookings/{$booking->reference}/cancel")
            ->assertOk()
            ->assertJsonPath('status', 'cancelled');
    }

    public function test_a_rejected_booking_cannot_be_cancelled(): void
    {
        $booking = ProviderBooking::factory()->create(['status' => 'rejected']);

        $this->withToken('vbp-demo-beit-alward')->postJson("/providers/beit-alward/bookings/{$booking->reference}/cancel")
            ->assertConflict()
            ->assertJsonPath('status', 'rejected');
    }

    public function test_the_failure_simulation_answers_503(): void
    {
        config(['providers.failure_rate' => 100]);

        $this->create()->assertServiceUnavailable();
        $this->assertSame(0, ProviderBooking::count());
    }
}
