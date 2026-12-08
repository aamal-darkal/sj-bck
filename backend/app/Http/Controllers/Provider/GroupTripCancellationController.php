<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\CancelGroupTripRequest;
use App\Http\Resources\GroupTripResource;
use App\Models\GroupTrip;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

class GroupTripCancellationController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    /**
     * Cancel a trip that has no active bookings and tell its registrants; with active bookings the office can only close registration.
     */
    public function store(CancelGroupTripRequest $request, GroupTrip $trip): GroupTripResource
    {
        DB::transaction(function () use ($request, $trip): void {
            $locked = GroupTrip::query()->lockForUpdate()->findOrFail($trip->id);

            abort_if($locked->isCancelled() || $locked->hasStarted(), 409, 'لا يمكن إلغاء رحلة ملغاة أو بدأت.');
            abort_if($locked->hasActiveBookings(), 409, 'لا يمكن إلغاء رحلة لها حجوزات فعالة. يمكنك إغلاق التسجيل فقط.');

            $locked->update([
                'cancelled_at' => now(),
                'cancellation_reason' => $request->validated('reason'),
            ]);
        });

        $this->notifications->notifyRegistrantsOfTripCancellation($trip->fresh());

        return GroupTripResource::make(GroupTrip::query()->withSeats()->findOrFail($trip->id));
    }
}
