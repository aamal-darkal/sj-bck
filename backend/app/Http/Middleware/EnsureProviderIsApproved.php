<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProviderIsApproved
{
    /**
     * Block provider features until the admin approves the provider account.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $status = $request->user()?->providerProfile?->account_status;

        if ($status !== 'approved') {
            return response()->json([
                'message' => $status === 'rejected' ? 'تم رفض حساب المزود.' : 'حساب المزود قيد المراجعة.',
                'account_status' => $status,
            ], 403);
        }

        return $next($request);
    }
}
