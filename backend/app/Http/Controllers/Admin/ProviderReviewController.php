<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewProviderRequest;
use App\Http\Resources\ProviderProfileResource;
use App\Models\ProviderProfile;
use App\Services\NotificationService;

class ProviderReviewController extends Controller
{
    /**
     * Approve or reject a pending provider account.
     */
    public function update(
        ReviewProviderRequest $request,
        ProviderProfile $providerProfile,
        NotificationService $notifications,
    ): ProviderProfileResource {
        $providerProfile->update([
            'account_status' => $request->validated('account_status'),
            'review_note' => $request->validated('review_note'),
        ]);

        $notifications->notifyProviderOfReview($providerProfile);

        return ProviderProfileResource::make($providerProfile->load(['user', 'mainCategory']));
    }
}
