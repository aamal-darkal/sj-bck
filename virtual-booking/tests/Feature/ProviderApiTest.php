<?php

namespace Tests\Feature;

use App\Models\Provider;
use App\Models\ProviderBooking;
use Database\Seeders\ProviderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProviderSeeder::class);
    }

    private function payload(): array
    {
        return [
            'customer_name' => 'سارة الأحمد',
            'customer_email' => 'sara@example.com',
            'start_date' => '2027-01-02',
            'end_date' => '2027-01-04',
            'persons' => 2,
        ];
    }

    public function test_the_platform_flow_works_for_every_seeded_provider_with_its_demo_token(): void
    {
        foreach (array_keys(ProviderSeeder::providers()) as $slug) {
            $headers = ['Authorization' => "Bearer vbp-demo-{$slug}", 'Idempotency-Key' => "key-{$slug}"];

            $reference = $this->withHeaders($headers)
                ->postJson("/providers/{$slug}/services/any-service/bookings", $this->payload())
                ->assertCreated()
                ->assertExactJson(['reference' => ProviderBooking::where('provider_code', $slug)->value('reference'), 'status' => 'pending'])
                ->json('reference');

            $this->withHeaders($headers)->getJson("/providers/{$slug}/bookings/{$reference}")->assertOk()->assertJsonPath('status', 'pending');
            $this->withHeaders($headers)->postJson("/providers/{$slug}/bookings/{$reference}/cancel")->assertOk()->assertJsonPath('status', 'cancelled');
        }
    }

    public function test_the_token_failures_keep_their_answers(): void
    {
        $this->withToken('vbp-demo-beit-alward')->postJson('/providers/unknown/services/x/bookings', $this->payload())
            ->assertNotFound()->assertExactJson(['message' => 'Unknown provider.']);

        $this->withToken('wrong')->getJson('/providers/beit-alward/bookings/VBP-X')
            ->assertUnauthorized()->assertExactJson(['message' => 'Invalid token.']);

        $this->getJson('/providers/beit-alward/bookings/VBP-X')->assertUnauthorized();
        $this->withToken('vbp-demo-dar-alshahba')->getJson('/providers/beit-alward/bookings/VBP-X')->assertUnauthorized();
    }

    public function test_a_token_override_applies_after_seeding_and_the_old_token_stops_working(): void
    {
        config(['providers.tokens.beit-alward' => 'custom-token']);
        $this->seed(ProviderSeeder::class);

        $this->withToken('custom-token')->getJson('/providers/beit-alward/bookings/VBP-X')->assertNotFound();
        $this->withToken('vbp-demo-beit-alward')->getJson('/providers/beit-alward/bookings/VBP-X')->assertUnauthorized();
    }

    public function test_the_configured_token_codes_are_the_seeded_providers(): void
    {
        $this->assertEqualsCanonicalizing(array_keys(ProviderSeeder::providers()), array_keys(config('providers.tokens')));
    }

    public function test_a_provider_cannot_query_or_cancel_another_providers_booking(): void
    {
        $other = ProviderBooking::factory()->create(['provider_code' => 'shifa-hospital', 'status' => 'confirmed']);

        $this->withToken('vbp-demo-beit-alward')->getJson("/providers/beit-alward/bookings/{$other->reference}")->assertNotFound();
        $this->withToken('vbp-demo-beit-alward')->postJson("/providers/beit-alward/bookings/{$other->reference}/cancel")->assertNotFound();

        $this->withToken('vbp-demo-beit-alward')->getJson("/providers/shifa-hospital/bookings/{$other->reference}")->assertUnauthorized();
        $this->withToken('vbp-demo-beit-alward')->postJson("/providers/shifa-hospital/bookings/{$other->reference}/cancel")->assertUnauthorized();

        $this->assertSame('confirmed', $other->fresh()->status);
    }

    public function test_a_provider_cannot_create_or_replay_a_booking_in_another_providers_name(): void
    {
        $other = ProviderBooking::factory()->create(['provider_code' => 'shifa-hospital', 'idempotency_key' => 'shared-key']);
        $headers = ['Authorization' => 'Bearer vbp-demo-beit-alward', 'Idempotency-Key' => 'shared-key'];

        $this->withHeaders($headers)->postJson('/providers/shifa-hospital/services/x/bookings', $this->payload())->assertUnauthorized();
        $this->assertSame(1, ProviderBooking::count());

        $created = $this->withHeaders($headers)->postJson('/providers/beit-alward/services/x/bookings', $this->payload())
            ->assertCreated()->json('reference');

        $this->assertNotSame($other->reference, $created);
        $this->assertSame('pending', $other->fresh()->status);
        $this->assertSame('shifa-hospital', $other->fresh()->provider_code);
        $this->assertSame('beit-alward', ProviderBooking::where('reference', $created)->value('provider_code'));
    }

    public function test_a_booking_belongs_to_its_provider_by_slug(): void
    {
        $booking = ProviderBooking::factory()->create(['provider_code' => 'khuta-sham']);

        $this->assertSame('khuta-sham', $booking->provider->slug);
        $this->assertTrue(Provider::where('slug', 'khuta-sham')->firstOrFail()->bookings->contains($booking));
    }
}
