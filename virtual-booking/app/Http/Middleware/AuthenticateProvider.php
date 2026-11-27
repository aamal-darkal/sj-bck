<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the hosted provider from the URL and checks its bearer token. Also applies the demo
 * delay and failure simulation before the request is handled.
 */
class AuthenticateProvider
{
    public function handle(Request $request, Closure $next): Response
    {
        $code = (string) $request->route('provider');
        $provider = config("providers.providers.{$code}");

        if (! $provider) {
            return response()->json(['message' => 'Unknown provider.'], 404);
        }

        if (! hash_equals($provider['token'], (string) $request->bearerToken())) {
            return response()->json(['message' => 'Invalid token.'], 401);
        }

        if (config('providers.delay_ms') > 0) {
            usleep(config('providers.delay_ms') * 1000);
        }

        if (random_int(1, 100) <= config('providers.failure_rate')) {
            return response()->json(['message' => 'Service temporarily unavailable.'], 503);
        }

        return $next($request);
    }
}
