<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdateEmailRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\VerificationEmailSender;

class EmailController extends Controller
{
    /**
     * Correct the email of an unverified account and send a new verification link to it.
     * A rejected request sends nothing and does not count toward the link limits.
     */
    public function update(UpdateEmailRequest $request, VerificationEmailSender $sender): UserResource
    {
        $user = $request->user();

        $sender->send($user, fn (User $user) => $user->forceFill([
            'email' => $request->validated('email'),
            'email_verified_at' => null,
        ])->save());

        return UserResource::make($user->loadMissing('providerProfile'))
            ->additional(['message' => 'تم تغيير البريد الإلكتروني، وأرسلنا رابط التأكيد إلى العنوان الجديد.']);
    }
}
