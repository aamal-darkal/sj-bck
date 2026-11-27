<?php

namespace App\Rules;

use App\Services\Booking\BookingHostGuard;
use App\Services\Booking\ProviderCallFailed;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An http(s) address of an external booking system whose host is not internal (checked again on every call by
 * BookingHostGuard, since DNS answers can change after saving).
 */
class PublicBookingUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $parts = is_string($value) ? parse_url($value) : false;

        if (! $parts || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host'])) {
            $fail('أدخل عنواناً يبدأ بـ http:// أو https://.');

            return;
        }

        try {
            app(BookingHostGuard::class)->addressFor($parts['host']);
        } catch (ProviderCallFailed $exception) {
            $fail($exception->retryable
                ? 'تعذّر العثور على هذا العنوان؛ تحقّق من اسم النطاق.'
                : 'لا يُقبل عنوان داخلي أو محلي؛ أدخل العنوان العام لنظام الحجز.');
        }
    }
}
