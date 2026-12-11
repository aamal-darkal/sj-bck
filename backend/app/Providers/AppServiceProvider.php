<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Lang;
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

        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(5)->by(Str::transliterate(Str::lower($request->string('email')).'|'.$request->ip())),
            Limit::perMinute(30)->by('login:ip:'.$request->ip())->response(
                fn (Request $request, array $headers) => $this->throttled('محاولات دخول كثيرة من هذا الجهاز. حاول مجدداً بعد دقيقة.', $headers)
            ),
        ]);

        RateLimiter::for('public-reads', fn (Request $request): Limit => Limit::perMinute(120)->by('public:'.$request->ip())->response(
            fn (Request $request, array $headers) => $this->throttled('طلبات كثيرة. يرجى المحاولة بعد قليل.', $headers)
        ));

        RateLimiter::for('map-points', fn (Request $request): Limit => Limit::perMinute(600)->by('map:'.$request->ip())->response(
            fn (Request $request, array $headers) => $this->throttled('طلبات كثيرة. يرجى المحاولة بعد قليل.', $headers)
        ));

        RateLimiter::for('booking-connection-test', fn (Request $request): Limit => Limit::perMinute(10)->by(
            'provider:'.$request->user()->providerProfile->id
        ));

        RateLimiter::for('route', fn (Request $request): Limit => Limit::perMinute(30)->by('route:'.$request->user()->id));

        RateLimiter::for('geocode', fn (Request $request): Limit => Limit::perSecond(1)->by('geocode:'.$request->user()->id));

        RateLimiter::for('register', fn (Request $request): array => [
            Limit::perMinute(5)->by('register:minute:'.$request->ip())->response(
                fn (Request $request, array $headers) => $this->throttled('محاولات تسجيل كثيرة من هذا الجهاز. حاول مجدداً بعد دقيقة.', $headers)
            ),
            Limit::perHour(30)->by('register:hour:'.$request->ip())->response(
                fn (Request $request, array $headers) => $this->throttled('محاولات تسجيل كثيرة من هذا الجهاز. حاول مجدداً بعد ساعة.', $headers)
            ),
        ]);

        RateLimiter::for('email-change-attempts', fn (Request $request): array => [
            Limit::perMinute(10)->by('email-change-attempts:minute:'.$request->user()->id)->response(
                fn (Request $request, array $headers) => $this->throttled('محاولات كثيرة لتغيير البريد. حاول مجدداً بعد دقيقة.', $headers)
            ),
            Limit::perHour(30)->by('email-change-attempts:hour:'.$request->user()->id)->response(
                fn (Request $request, array $headers) => $this->throttled('محاولات كثيرة لتغيير البريد. حاول مجدداً بعد ساعة.', $headers)
            ),
        ]);

        VerifyEmail::toMailUsing(fn (User $user, string $url): MailMessage => (new MailMessage)
            ->subject(Lang::get('Verify your email address'))
            ->line(Lang::get('Please click the button below to verify your email address.'))
            ->action(Lang::get('Verify Email Address'), $url)
            ->line(Lang::get('This verification link will expire in :count minutes.', ['count' => config('auth.verification.expire', 60)]))
            ->line(Lang::get('If you did not create an account, no further action is required.')));

        ResetPassword::createUrlUsing(fn (User $user, string $token): string => config('app.frontend_url')
            .'/reset-password?'.http_build_query(['token' => $token, 'email' => $user->getEmailForPasswordReset()]));
    }

    /**
     * @param  array<string, string|int>  $headers
     */
    private function throttled(string $message, array $headers): JsonResponse
    {
        return response()->json(['message' => $message, 'reason' => 'too_many_attempts'], 429, $headers);
    }
}
