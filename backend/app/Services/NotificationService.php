<?php

namespace App\Services;

use App\Models\ProviderProfile;
use App\Models\User;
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
}
