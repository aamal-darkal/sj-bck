<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    /**
     * Verify the email from the signed link and redirect to the frontend with the result.
     * The signature is checked before any lookup, so a bad link never reveals whether an account exists.
     * A provider waiting for review is announced to the admins only now, once the email is confirmed.
     */
    public function __invoke(Request $request, string $id, string $hash): RedirectResponse
    {
        if (! $request->hasValidSignature()) {
            return $this->result('invalid');
        }

        $user = User::find($id);

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return $this->result('invalid');
        }

        if ($user->hasVerifiedEmail()) {
            return $this->result('already');
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));

            if ($user->providerProfile?->account_status === 'pending') {
                $this->notifications->notifyAdminsOfNewProvider($user->providerProfile);
            }
        }

        return $this->result('success');
    }

    /**
     * @param  'success'|'already'|'invalid'  $status
     */
    private function result(string $status): RedirectResponse
    {
        return redirect()->away(config('app.frontend_url').'/email-verified?'.http_build_query(['status' => $status]));
    }
}
