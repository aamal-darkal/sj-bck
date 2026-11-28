<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateEmailRequest;
use App\Http\Resources\UserResource;

class EmailController extends Controller
{
    /**
     * Correct the email of an unverified account and send a new verification link to it.
     */
    public function update(UpdateEmailRequest $request): UserResource
    {
        $user = $request->user();
        $user->forceFill(['email' => $request->validated('email'), 'email_verified_at' => null])->save();
        $user->sendEmailVerificationNotification();

        return UserResource::make($user->loadMissing('providerProfile'))
            ->additional(['message' => 'تم تغيير البريد الإلكتروني، وأرسلنا رابط التأكيد إلى العنوان الجديد.']);
    }
}
