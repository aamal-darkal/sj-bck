<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\VerificationEmailSender;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Resend the email verification link. An already verified account sends and counts nothing.
     */
    public function store(Request $request, VerificationEmailSender $sender): JsonResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => 'البريد الإلكتروني مؤكد مسبقاً.']);
        }

        $sender->send($request->user());

        return response()->json(['message' => 'تم إرسال رابط التأكيد.']);
    }
}
