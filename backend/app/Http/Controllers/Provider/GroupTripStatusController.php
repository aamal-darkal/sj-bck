<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\GroupTripStatusRequest;
use App\Http\Resources\GroupTripResource;
use App\Models\GroupTrip;

class GroupTripStatusController extends Controller
{
    /**
     * Close registration or reopen it. Closing sends no notification.
     */
    public function update(GroupTripStatusRequest $request, GroupTrip $trip): GroupTripResource
    {
        abort_if($trip->isCancelled() || $trip->hasStarted(), 409, 'لا يمكن تغيير حالة رحلة ملغاة أو بدأت.');

        $trip->update(['status' => $request->validated('status')]);

        return GroupTripResource::make(GroupTrip::query()->withSeats()->findOrFail($trip->id));
    }
}
