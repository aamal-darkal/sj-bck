<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProviderLoginRequest;
use App\Models\Provider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Login and logout of a provider's staff. The password is shared by all providers, so failed attempts
 * are limited per provider and IP address.
 */
class ProviderSessionController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function store(ProviderLoginRequest $request, Provider $provider): RedirectResponse
    {
        $key = $provider->slug.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            return $this->failed("محاولات كثيرة. حاول مرة أخرى بعد {$seconds} ثانية.");
        }

        if (! Hash::check($request->validated('password'), $provider->password)) {
            RateLimiter::hit($key);

            return $this->failed('كلمة المرور غير صحيحة.');
        }

        RateLimiter::clear($key);
        Auth::guard('provider')->login($provider);
        $request->session()->regenerate();

        return redirect()->route('provider.show', $provider);
    }

    public function destroy(Request $request, Provider $provider): RedirectResponse
    {
        Auth::guard('provider')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('provider.show', $provider);
    }

    private function failed(string $message): RedirectResponse
    {
        return back()->withErrors(['password' => $message]);
    }
}
