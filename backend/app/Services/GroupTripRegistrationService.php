<?php

namespace App\Services;

use App\Models\GroupTrip;
use App\Models\GroupTripRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registers tourists for a group trip and keeps the seat count honest: every change locks the trip row first,
 * then counts the registered persons, so two requests cannot take the last seats together.
 *
 * A registration keeps the price per person it was made at; changing the persons keeps that price,
 * while registering again after a cancellation takes the trip's current price.
 */
class GroupTripRegistrationService
{
    public function __construct(private NotificationService $notifications) {}

    /**
     * Register, change the number of persons of, or re-activate the user's registration.
     */
    public function save(User $user, GroupTrip $trip, int $persons): GroupTripRegistration
    {
        $isNewRegistration = false;

        $registration = DB::transaction(function () use ($user, $trip, $persons, &$isNewRegistration): GroupTripRegistration {
            $locked = GroupTrip::query()->lockForUpdate()->findOrFail($trip->id);
            $this->assertChangeable($locked);

            $registration = $locked->registrations()->where('user_id', $user->id)->lockForUpdate()->first();
            $isRegistered = $registration?->status === 'registered';
            $isNewRegistration = ! $isRegistered;

            if (! $isRegistered || $persons > $registration->persons) {
                abort_if($locked->status === 'closed', 409, 'التسجيل في هذه الرحلة مغلق.');

                $others = $locked->registrations()->where('status', 'registered')
                    ->where('user_id', '!=', $user->id)->sum('persons');

                if ($others + $persons > $locked->capacity) {
                    throw ValidationException::withMessages([
                        'persons' => 'لا تتوفر مقاعد كافية في الرحلة. المقاعد المتبقية: '.max(0, $locked->capacity - $others).'.',
                    ]);
                }
            }

            if ($registration === null) {
                return $locked->registrations()->create([
                    'user_id' => $user->id,
                    'persons' => $persons,
                    'price_per_person' => $locked->price,
                    'status' => 'registered',
                ]);
            }

            $registration->update([
                'persons' => $persons,
                'status' => 'registered',
                'price_per_person' => $isRegistered ? $registration->price_per_person : $locked->price,
            ]);

            return $registration;
        });

        if ($isNewRegistration) {
            $this->notifications->notifyOfficeOfRegistration($registration, 'registered');
        }

        return $registration;
    }

    public function cancel(User $user, GroupTrip $trip): GroupTripRegistration
    {
        $registration = DB::transaction(function () use ($user, $trip): GroupTripRegistration {
            $locked = GroupTrip::query()->lockForUpdate()->findOrFail($trip->id);
            $this->assertChangeable($locked);

            $registration = $locked->registrations()->where('user_id', $user->id)->where('status', 'registered')->lockForUpdate()->first();
            abort_if($registration === null, 404);

            $registration->update(['status' => 'cancelled']);

            return $registration;
        });

        $this->notifications->notifyOfficeOfRegistration($registration, 'cancelled');

        return $registration;
    }

    /**
     * Registrations change until the day before the trip starts, and never on a cancelled trip.
     */
    private function assertChangeable(GroupTrip $trip): void
    {
        abort_if($trip->isCancelled(), 409, 'الرحلة ملغاة.');
        abort_if($trip->hasStarted(), 409, 'انتهى وقت تعديل التسجيل لهذه الرحلة.');
    }
}
