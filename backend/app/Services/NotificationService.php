<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\GroupTrip;
use App\Models\GroupTripRegistration;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Notifications\BookingCancellationFailedForAdmins;
use App\Notifications\BookingFailedForAdmins;
use App\Notifications\BookingReceived;
use App\Notifications\BookingStatusChanged;
use App\Notifications\ComplaintHandled;
use App\Notifications\GroupTripCancelled;
use App\Notifications\GroupTripRegistrationChanged;
use App\Notifications\NewComplaintFiled;
use App\Notifications\NewProviderRegistered;
use App\Notifications\ProviderAccountReviewed;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    /**
     * Tell every active admin that a provider account is waiting for review.
     */
    public function notifyAdminsOfNewProvider(ProviderProfile $providerProfile): void
    {
        Notification::send($this->activeAdmins(), new NewProviderRegistered($providerProfile));
    }

    /**
     * Tell every active admin that a tourist filed a complaint.
     */
    public function notifyAdminsOfComplaint(Complaint $complaint): void
    {
        Notification::send($this->activeAdmins(), new NewComplaintFiled($complaint));
    }

    /**
     * Tell the tourist that their complaint was resolved or rejected.
     */
    public function notifyTouristOfComplaint(Complaint $complaint): void
    {
        $complaint->user->notify(new ComplaintHandled($complaint));
    }

    /**
     * Tell the provider that their account was approved or rejected.
     */
    public function notifyProviderOfReview(ProviderProfile $providerProfile): void
    {
        $providerProfile->user->notify(new ProviderAccountReviewed($providerProfile));
    }

    /**
     * Tell the tourist that their booking changed status, or that a cancellation could not be sent.
     */
    public function notifyTouristOfBooking(Booking $booking, bool $cancellationFailed = false): void
    {
        $booking->user->notify(new BookingStatusChanged($booking, $cancellationFailed));
    }

    /**
     * Tell every active admin that a booking could not be sent to its provider.
     */
    public function notifyAdminsOfFailedBooking(Booking $booking): void
    {
        Notification::send($this->activeAdmins(), new BookingFailedForAdmins($booking));
    }

    /**
     * Tell every active admin that a booking the tourist cancelled could not be cancelled at its provider.
     */
    public function notifyAdminsOfFailedProviderCancellation(Booking $booking): void
    {
        Notification::send($this->activeAdmins(), new BookingCancellationFailedForAdmins($booking));
    }

    /**
     * Tell the provider that a new booking reached their booking system.
     */
    public function notifyProviderOfBooking(Booking $booking): void
    {
        $booking->service->provider->user->notify(new BookingReceived($booking));
    }

    /**
     * Tell the provider that the tourist asked to cancel a booking on their service.
     */
    public function notifyProviderOfCancellationRequest(Booking $booking): void
    {
        $booking->service->provider->user->notify(new BookingReceived($booking, 'cancel_requested'));
    }

    /**
     * Tell the provider that a booking on their service was cancelled.
     */
    public function notifyProviderOfCancellation(Booking $booking): void
    {
        $booking->service->provider->user->notify(new BookingReceived($booking, 'cancelled'));
    }

    /**
     * Tell the office that a tourist registered for its trip or cancelled their registration.
     *
     * @param  'registered'|'cancelled'  $event
     */
    public function notifyOfficeOfRegistration(GroupTripRegistration $registration, string $event): void
    {
        $registration->trip->provider->user->notify(new GroupTripRegistrationChanged($registration, $event));
    }

    /**
     * Tell every registered tourist that the office cancelled the trip.
     */
    public function notifyRegistrantsOfTripCancellation(GroupTrip $trip): void
    {
        $registrants = User::query()->whereIn('id', $trip->registrations()->where('status', 'registered')->select('user_id'))->get();

        Notification::send($registrants, new GroupTripCancelled($trip));
    }

    /**
     * When an admin goes back to tourist, drop the admin notifications they received (new providers and
     * complaints carry other users' details). Their own notifications and other admins' copies stay.
     */
    public function forgetAdminNotifications(User $user): void
    {
        $user->notifications()->whereIn('type', [NewProviderRegistered::TYPE, NewComplaintFiled::TYPE, BookingFailedForAdmins::TYPE, BookingCancellationFailedForAdmins::TYPE])->delete();
    }

    /**
     * @return Collection<int, User>
     */
    private function activeAdmins(): Collection
    {
        return User::query()->where('role', 'admin')->where('status', 'active')->get();
    }
}
