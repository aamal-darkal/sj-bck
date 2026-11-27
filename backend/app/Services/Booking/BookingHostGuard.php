<?php

namespace App\Services\Booking;

/**
 * Keeps calls to providers' booking systems away from the platform's own network.
 *
 * A host is accepted only when every address it resolves to is public (not private, loopback, link-local or
 * reserved). The caller then connects to the exact address that was checked, so a DNS answer that changes between
 * the check and the request (DNS rebinding) cannot redirect it. Local development may allow internal hosts
 * (services.booking.allow_private_hosts) for the Virtual Booking Provider.
 */
class BookingHostGuard
{
    public function __construct(private HostResolver $resolver) {}

    public function allowsInternalHosts(): bool
    {
        return (bool) config('services.booking.allow_private_hosts');
    }

    /**
     * The checked public address to connect to, or null when internal hosts are allowed and no pinning is needed.
     *
     * @throws ProviderCallFailed when the host is internal or cannot be resolved
     */
    public function addressFor(string $host): ?string
    {
        if ($this->allowsInternalHosts()) {
            return null;
        }

        $host = strtolower(trim($host, '[]'));

        if ($host === 'localhost' || str_ends_with($host, '.localhost')) {
            throw new ProviderCallFailed("The booking system host {$host} is internal.", retryable: false);
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : $this->resolver->resolve($host);

        if ($addresses === []) {
            throw new ProviderCallFailed("The booking system host {$host} could not be resolved.");
        }

        foreach ($addresses as $address) {
            if (self::isInternalAddress($address)) {
                throw new ProviderCallFailed("The booking system host {$host} resolves to an internal address ({$address}).", retryable: false);
            }
        }

        return $addresses[0];
    }

    /**
     * Pinning a connection to the checked address needs curl (CURLOPT_RESOLVE). Without it Guzzle would fall back
     * to its stream handler, which ignores the pin, so calls are refused instead.
     */
    public function canPinConnections(): bool
    {
        return extension_loaded('curl') && defined('CURLOPT_RESOLVE');
    }

    /**
     * Private, loopback, link-local (169.254.0.0/16, fe80::/10) and other reserved ranges.
     */
    public static function isInternalAddress(string $address): bool
    {
        return ! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
}
