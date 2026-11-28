<?php

namespace App\Services;

use App\Models\User;
use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Sends verification links within one a minute and six an hour per account.
 * Only a link that was actually sent counts. A per-account lock keeps two concurrent
 * requests from both passing the check, and a failed send rolls back and counts nothing.
 */
class VerificationEmailSender
{
    public const PER_MINUTE = 1;

    public const PER_HOUR = 6;

    /**
     * Run the optional change (such as a new email) and send a link, or answer 429.
     *
     * @param  (Closure(User): void)|null  $change
     */
    public function send(User $user, ?Closure $change = null): void
    {
        $lock = Cache::lock(self::lockKey($user), 30);

        if (! $lock->get()) {
            $this->throttled('يتم إرسال رابط التأكيد الآن. حاول مجدداً بعد قليل.', 5);
        }

        try {
            $this->ensureAllowed($user);

            DB::transaction(function () use ($user, $change): void {
                if ($change) {
                    $change($user);
                }

                $user->sendEmailVerificationNotification();
            });

            RateLimiter::hit(self::minuteKey($user), 60);
            RateLimiter::hit(self::hourKey($user), 3600);
        } finally {
            $lock->release();
        }
    }

    public static function minuteKey(User $user): string
    {
        return 'verification-email:minute:'.$user->id;
    }

    public static function hourKey(User $user): string
    {
        return 'verification-email:hour:'.$user->id;
    }

    public static function lockKey(User $user): string
    {
        return 'verification-email:lock:'.$user->id;
    }

    private function ensureAllowed(User $user): void
    {
        if (RateLimiter::tooManyAttempts(self::hourKey($user), self::PER_HOUR)) {
            $this->throttled('طلبت روابط تأكيد كثيرة. حاول مجدداً بعد ساعة.', RateLimiter::availableIn(self::hourKey($user)));
        }

        if (RateLimiter::tooManyAttempts(self::minuteKey($user), self::PER_MINUTE)) {
            $this->throttled('يمكنك طلب رابط تأكيد جديد بعد دقيقة.', RateLimiter::availableIn(self::minuteKey($user)));
        }
    }

    private function throttled(string $message, int $retryAfter): never
    {
        throw new HttpResponseException(response()->json(
            ['message' => $message, 'reason' => 'verification_throttled'],
            429,
            ['Retry-After' => max($retryAfter, 1)],
        ));
    }
}
