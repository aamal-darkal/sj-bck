<?php

namespace App\Http\Controllers;

use App\Http\Requests\DecideBookingRequest;
use App\Models\Provider;
use Illuminate\Http\RedirectResponse;

/**
 * What a provider's staff do with their own incoming requests: confirm or reject a pending one.
 * Bookings are looked up only among the logged-in provider's own, so another provider's reference is a 404.
 */
class ProviderBookingController extends Controller
{
    public function decide(DecideBookingRequest $request, Provider $provider, string $reference): RedirectResponse
    {
        $booking = $provider->bookings()->where('reference', $reference)->firstOrFail();
        $decision = $request->validated('decision');

        if ($booking->status !== 'pending') {
            return redirect()->route('provider.show', $provider)
                ->with('status', "لا يمكن تغيير الحجز {$booking->reference} لأنه ليس قيد الانتظار.");
        }

        $booking->update(['status' => $decision]);

        $message = $decision === 'confirmed' ? 'تم تأكيد الحجز' : 'تم رفض الحجز';

        return redirect()->route('provider.show', $provider)->with('status', "{$message} {$booking->reference}.");
    }
}
