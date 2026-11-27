<?php

namespace App\Services\Booking;

use RuntimeException;

/**
 * A call to a provider's booking system that did not give a usable answer. Retryable failures (no connection,
 * timeouts, 5xx, 408/429, malformed answers) are tried again; others (other 4xx) will not succeed on retry.
 */
class ProviderCallFailed extends RuntimeException
{
    public function __construct(string $message, public readonly bool $retryable = true)
    {
        parent::__construct($message);
    }
}
