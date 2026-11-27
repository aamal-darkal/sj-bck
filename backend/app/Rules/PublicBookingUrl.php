<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An http(s) address of an external booking system. Outside local development, addresses that point into
 * private, loopback or reserved networks are refused, so the platform cannot be used to reach its own network.
 * Local development allows them (services.booking.allow_private_hosts) for the Virtual Booking Provider.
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

        if (config('services.booking.allow_private_hosts') || ! self::isInternal($parts['host'])) {
            return;
        }

        $fail('لا يُقبل عنوان داخلي أو محلي؛ أدخل العنوان العام لنظام الحجز.');
    }

    /**
     * Whether the host is "localhost", an internal IP, or a name that resolves only to internal IPs.
     */
    public static function isInternal(string $host): bool
    {
        $host = strtolower(trim($host, '[]'));

        if ($host === 'localhost' || str_ends_with($host, '.localhost')) {
            return true;
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return true;
            }
        }

        return false;
    }
}
