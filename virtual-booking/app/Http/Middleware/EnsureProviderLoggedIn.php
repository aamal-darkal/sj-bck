<?php

namespace App\Http\Middleware;

use App\Models\Provider;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through only when the session belongs to the provider named in the URL; anyone else
 * is sent to that provider's login form.
 */
class EnsureProviderLoggedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Provider $provider */
        $provider = $request->route('provider');

        if (Auth::guard('provider')->id() !== $provider->id) {
            return redirect()->route('provider.show', $provider);
        }

        return $next($request);
    }
}
