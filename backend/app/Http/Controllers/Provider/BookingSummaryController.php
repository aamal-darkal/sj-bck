<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProviderBookingSummaryResource;
use App\Models\Booking;
use Illuminate\Http\Request;

/**
 * Booking counts of the signed-in provider's own services.
 */
class BookingSummaryController extends Controller
{
    /** How far back "recent" bookings go. */
    private const RECENT_DAYS = 30;

    /**
     * "Upcoming" means confirmed and starting today or later, where today is the UTC date.
     */
    public function show(Request $request): ProviderBookingSummaryResource
    {
        $providerId = $request->user()->providerProfile->id;
        $todayUtc = now('UTC')->toDateString();

        $recent = Booking::query()->ofProvider($providerId)->where('created_at', '>=', now()->subDays(self::RECENT_DAYS));
        $byStatus = Booking::countsByStatus(Booking::query()->ofProvider($providerId));

        return ProviderBookingSummaryResource::make([
            'total' => array_sum($byStatus),
            'by_status' => $byStatus,
            'upcoming_confirmed' => Booking::query()->ofProvider($providerId)->where('status', 'confirmed')->where('start_date', '>=', $todayUtc)->count(),
            'last_30_days' => (clone $recent)->count(),
            'by_day' => Booking::countsByDay($recent, self::RECENT_DAYS),
        ]);
    }
}
