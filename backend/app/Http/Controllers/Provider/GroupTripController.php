<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\GroupTripRequest;
use App\Http\Resources\GroupTripResource;
use App\Models\GroupTrip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class GroupTripController extends Controller
{
    /**
     * The signed-in office's trips, newest start first.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('publish', GroupTrip::class);

        $trips = $request->user()->providerProfile->groupTrips()
            ->withSeats()
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        return GroupTripResource::collection($trips);
    }

    public function show(GroupTrip $trip): GroupTripResource
    {
        Gate::authorize('manage', $trip);

        return GroupTripResource::make($this->withSeats($trip));
    }

    public function store(GroupTripRequest $request): JsonResponse
    {
        $trip = $request->user()->providerProfile->groupTrips()->create([
            ...$request->validated(),
            'status' => 'open',
        ]);

        return GroupTripResource::make($this->withSeats($trip))->response()->setStatusCode(201);
    }

    /**
     * Edit a trip that has not started or been cancelled. Dates stay fixed once anyone registered
     * or an office booking exists, and capacity never drops below the persons already registered.
     */
    public function update(GroupTripRequest $request, GroupTrip $trip): GroupTripResource
    {
        DB::transaction(function () use ($request, $trip): void {
            $trip = GroupTrip::query()->lockForUpdate()->findOrFail($trip->id);

            abort_if($trip->isCancelled() || $trip->hasStarted(), 409, 'لا يمكن تعديل رحلة ملغاة أو بدأت.');

            $datesChanged = $trip->start_date->toDateString() !== $request->validated('start_date')
                || $trip->end_date->toDateString() !== $request->validated('end_date');

            if ($datesChanged && ($trip->registrations()->exists() || $trip->bookings()->exists())) {
                throw ValidationException::withMessages([
                    'start_date' => 'لا يمكن تغيير التواريخ بعد وجود تسجيلات أو حجوزات للرحلة.',
                ]);
            }

            if ($request->validated('capacity') < $trip->registeredPersons()) {
                throw ValidationException::withMessages([
                    'capacity' => 'السعة أقل من عدد الأشخاص المسجلين حالياً.',
                ]);
            }

            $trip->update($request->validated());
        });

        return GroupTripResource::make($this->withSeats($trip));
    }

    /**
     * Delete a trip nobody registered for and no booking was made for; otherwise close or cancel it.
     */
    public function destroy(GroupTrip $trip): Response
    {
        Gate::authorize('manage', $trip);

        abort_if(
            $trip->registrations()->exists() || $trip->bookings()->exists(),
            409,
            'لا يمكن حذف رحلة لها تسجيلات أو حجوزات. أغلق التسجيل أو ألغِ الرحلة بدلاً من ذلك.',
        );

        $trip->delete();
        Storage::disk('uploads')->deleteDirectory("group-trips/{$trip->id}");

        return response()->noContent();
    }

    private function withSeats(GroupTrip $trip): GroupTrip
    {
        return GroupTrip::query()->withSeats()->with('images')->findOrFail($trip->id);
    }
}
