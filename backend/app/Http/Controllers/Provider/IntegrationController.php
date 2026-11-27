<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\IntegrationRequest;
use App\Http\Resources\ProviderIntegrationResource;
use App\Models\Booking;
use App\Models\ProviderProfile;
use App\Services\Booking\ProviderBookingClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The signed-in provider's booking system settings, shared by all their services.
 */
class IntegrationController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $integration = $request->user()->providerProfile->integration()->first();

        return response()->json(['data' => $integration ? ProviderIntegrationResource::make($integration) : null]);
    }

    /**
     * Saving a new base URL while bookings are active is allowed, with a warning that they will use it.
     */
    public function update(IntegrationRequest $request): JsonResponse
    {
        $provider = $request->user()->providerProfile;
        $previousUrl = $provider->integration()->value('base_url');
        $integration = $provider->integration()->updateOrCreate([], $request->settings());

        $warning = $previousUrl !== null && $previousUrl !== $integration->base_url && $this->hasActiveBookings($provider)
            ? 'تغيّر العنوان الأساسي ولديك حجوزات قائمة؛ ستُتابَع حالتها وإلغاؤها على العنوان الجديد.'
            : null;

        return ProviderIntegrationResource::make($integration)
            ->additional(['meta' => ['warning' => $warning]])
            ->response()
            ->setStatusCode(200);
    }

    public function destroy(Request $request): Response
    {
        $provider = $request->user()->providerProfile;

        abort_if($this->hasActiveBookings($provider), 409, 'لديك حجوزات قائمة تحتاج إلى ربط الحجز لمتابعتها؛ لا يمكن حذفه الآن.');

        $provider->integration()->delete();

        return response()->noContent();
    }

    public function test(Request $request, ProviderBookingClient $client): JsonResponse
    {
        $integration = $request->user()->providerProfile->integration()->first();

        abort_unless($integration, 404, 'احفظ إعدادات ربط الحجز أولاً.');

        $check = $client->checkConnection($integration);

        return response()->json(['data' => ['ok' => $check->ok, 'message' => $check->message, 'http_status' => $check->httpStatus]]);
    }

    private function hasActiveBookings(ProviderProfile $provider): bool
    {
        return Booking::query()
            ->whereIn('status', Booking::ACTIVE)
            ->whereHas('service', fn ($service) => $service->where('provider_id', $provider->id))
            ->exists();
    }
}
