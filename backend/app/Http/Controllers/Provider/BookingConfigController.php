<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\BookingConfigRequest;
use App\Http\Resources\BookingConfigResource;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * How a service is booked in the provider's system; with the provider integration it makes the service bookable.
 */
class BookingConfigController extends Controller
{
    public function show(Service $service): JsonResponse
    {
        Gate::authorize('manage', $service);

        return response()->json(['data' => $service->bookingConfig ? BookingConfigResource::make($service->bookingConfig) : null]);
    }

    public function update(BookingConfigRequest $request, Service $service): JsonResponse
    {
        return BookingConfigResource::make($service->bookingConfig()->updateOrCreate([], $request->config()))
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(Service $service): Response
    {
        Gate::authorize('manage', $service);

        $service->bookingConfig()->delete();

        return response()->noContent();
    }
}
