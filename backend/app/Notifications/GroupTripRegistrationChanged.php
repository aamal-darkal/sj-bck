<?php

namespace App\Notifications;

use App\Models\GroupTripRegistration;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Tells the office that a tourist registered for one of its group trips or cancelled their registration.
 * In-app only.
 */
class GroupTripRegistrationChanged extends Notification
{
    use Queueable;

    /**
     * @param  'registered'|'cancelled'  $event
     */
    public function __construct(public GroupTripRegistration $registration, public string $event = 'registered') {}

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(User $notifiable): string
    {
        return $this->event === 'registered' ? 'group_trip.registered' : 'group_trip.registration_cancelled';
    }

    /**
     * @return array{message: string, group_trip_id: int, registration_id: int}
     */
    public function toArray(User $notifiable): array
    {
        $trip = $this->registration->trip->title;
        $name = $this->registration->user->name;

        return [
            'message' => $this->event === 'registered'
                ? "سجّل {$name} في رحلة «{$trip}» ({$this->registration->persons} أشخاص)."
                : "ألغى {$name} تسجيله في رحلة «{$trip}».",
            'group_trip_id' => $this->registration->trip_id,
            'registration_id' => $this->registration->id,
        ];
    }
}
