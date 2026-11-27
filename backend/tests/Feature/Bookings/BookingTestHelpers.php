<?php

namespace Tests\Feature\Bookings;

use App\Models\Booking;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * A provider linked to a fake booking system at https://vbp.test/providers/beit-alward.
 */
trait BookingTestHelpers
{
    protected function bookableService(array $attributes = [], ?ProviderProfile $provider = null): Service
    {
        $service = Service::factory()->create(['name' => 'غرفة مزدوجة', 'price' => 40, 'pricing_unit' => 'per_night', ...$attributes, ...($provider ? ['provider_id' => $provider->id] : [])]);

        $service->provider->integration()->firstOrCreate([], [
            'base_url' => 'https://vbp.test/providers/beit-alward/',
            'status_path' => '/bookings/{reference}',
            'status_method' => 'GET',
            'cancel_path' => '/bookings/{reference}/cancel',
            'cancel_method' => 'POST',
            'auth_token' => 'secret-provider-token',
        ]);

        $service->bookingConfig()->create([
            'create_path' => '/services/double-room/bookings',
            'http_method' => 'POST',
            'request_schema' => ['customer_name' => 'string', 'customer_email' => 'string', 'start_date' => 'date', 'end_date' => 'date', 'persons' => 'integer'],
            'response_schema' => ['reference' => 'string', 'status' => 'string'],
        ]);

        return $service;
    }

    /** @var array{reference: string, status: string}|null */
    private ?array $providerAnswer = null;

    /**
     * The provider answers every call with the given status (and a fixed reference). Calling it again changes
     * the answer (a second Http::fake would not replace the first).
     */
    protected function providerAnswers(string $status = 'pending', string $reference = 'VBP-123'): void
    {
        $isFaked = $this->providerAnswer !== null;
        $this->providerAnswer = ['reference' => $reference, 'status' => $status];

        if (! $isFaked) {
            Http::fake(['vbp.test/*' => fn () => Http::response($this->providerAnswer)]);
        }
    }

    protected function booking(string $status, array $attributes = []): Booking
    {
        $service = $attributes['service'] ?? $this->bookableService();
        unset($attributes['service']);

        return Booking::factory()->withStatus($status)->create([
            'user_id' => $this->tourist->id,
            'service_id' => $service->id,
            ...$attributes,
        ]);
    }

    protected function sentTo(string $path): ?Request
    {
        return Http::recorded(fn (Request $request) => str_contains($request->url(), $path))->first()[0] ?? null;
    }

    protected function tourist(): User
    {
        return User::factory()->tourist()->create(['name' => 'سارة الأحمد', 'email' => 'sara@example.com']);
    }
}
