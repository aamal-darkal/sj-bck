<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\ProviderBooking;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;

/**
 * The booking API each hosted provider exposes: create (idempotent by Idempotency-Key), status and cancel.
 */
class BookingController extends Controller
{
    /**
     * A repeated Idempotency-Key returns the booking made the first time instead of a new one.
     */
    public function store(StoreBookingRequest $request, string $provider, string $service): JsonResponse
    {
        $key = $request->idempotencyKey();

        if ($key === null) {
            return response()->json(['message' => 'The Idempotency-Key header is required.'], 400);
        }

        if ($existing = $this->findByKey($provider, $key)) {
            return $this->repeated($existing, $request, $service);
        }

        try {
            $booking = ProviderBooking::create([
                ...$request->validated(),
                'extra' => $request->extra() ?: null,
                'reference' => ProviderBooking::newReference(),
                'provider_code' => $provider,
                'service_code' => $service,
                'idempotency_key' => $key,
                'status' => 'pending',
            ]);
        } catch (UniqueConstraintViolationException) {
            return $this->repeated($this->findByKey($provider, $key), $request, $service);
        }

        return response()->json($booking->toApi(), 201);
    }

    public function show(string $provider, string $reference): JsonResponse
    {
        return response()->json($this->find($provider, $reference)->toApi());
    }

    public function cancel(string $provider, string $reference): JsonResponse
    {
        $booking = $this->find($provider, $reference);

        if ($booking->status === 'rejected') {
            return response()->json(['message' => 'A rejected booking cannot be cancelled.', ...$booking->toApi()], 409);
        }

        if ($booking->isActive()) {
            $booking->update(['status' => 'cancelled']);
        }

        return response()->json($booking->toApi());
    }

    private function findByKey(string $provider, string $key): ?ProviderBooking
    {
        return ProviderBooking::query()->where('provider_code', $provider)->where('idempotency_key', $key)->first();
    }

    private function find(string $provider, string $reference): ProviderBooking
    {
        return ProviderBooking::query()->where('provider_code', $provider)->where('reference', $reference)->firstOrFail();
    }

    private function repeated(ProviderBooking $booking, StoreBookingRequest $request, string $service): JsonResponse
    {
        $same = $booking->service_code === $service
            && $booking->start_date->toDateString() === $request->validated('start_date')
            && $booking->end_date->toDateString() === $request->validated('end_date')
            && $booking->persons === (int) $request->validated('persons');

        return $same
            ? response()->json($booking->toApi())
            : response()->json(['message' => 'This Idempotency-Key was already used for a different booking.'], 422);
    }
}
