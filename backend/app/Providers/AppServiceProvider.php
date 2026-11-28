<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn (): Password => Password::min(8)->letters()->numbers());

        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(5)->by(
            Str::transliterate(Str::lower($request->string('email')).'|'.$request->ip())
        ));

        RateLimiter::for('booking-connection-test', fn (Request $request): Limit => Limit::perMinute(10)->by(
            'provider:'.$request->user()->providerProfile->id
        ));

        RateLimiter::for('verification-email', fn (Request $request): array => [
            Limit::perMinute(1)->by('verification-email:minute:'.$request->user()->id)->response(
                fn (Request $request, array $headers) => $this->verificationThrottled('يمكنك طلب رابط تأكيد جديد بعد دقيقة.', $headers)
            ),
            Limit::perHour(6)->by('verification-email:hour:'.$request->user()->id)->response(
                fn (Request $request, array $headers) => $this->verificationThrottled('طلبت روابط تأكيد كثيرة. حاول مجدداً بعد ساعة.', $headers)
            ),
        ]);

        ResetPassword::createUrlUsing(fn (User $user, string $token): string => config('app.frontend_url')
            .'/reset-password?'.http_build_query(['token' => $token, 'email' => $user->getEmailForPasswordReset()]));
    }

    /**
     * @param  array<string, string|int>  $headers
     */
    private function verificationThrottled(string $message, array $headers): JsonResponse
    {
        return response()->json(['message' => $message, 'reason' => 'verification_throttled'], 429, $headers);
    }
}
