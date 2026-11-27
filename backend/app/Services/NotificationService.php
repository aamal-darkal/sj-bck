<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Notifications\BookingReceived;
use App\Notifications\BookingStatusChanged;
use App\Notifications\NewProviderRegistered;
use App\Notifications\ProviderAccountReviewed;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    /**
     * Tell every active admin that a provider account is waiting for review.
     */
    public function notifyAdminsOfNewProvider(ProviderProfile $providerProfile): void
    {
        $admins = User::query()->where('role', 'admin')->where('status', 'active')->get();

        Notification::send($admins, new NewProviderRegistered($providerProfile));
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
     * Tell the provider that a new booking reached their booking system.
     */
    public function notifyProviderOfBooking(Booking $booking): void
    {
        $booking->service->provider->user->notify(new BookingReceived($booking));
    }

    /**
     * Tell the provider that a booking on their service was cancelled.
     */
    public function notifyProviderOfCancellation(Booking $booking): void
    {
        $booking->service->provider->user->notify(new BookingReceived($booking, 'cancelled'));
    }
}
