<?php

namespace App\Services\Booking;

/**
 * The outcome of a provider's connection test, explained in Arabic.
 */
final readonly class ConnectionCheck
{
    public function __construct(
        public bool $ok,
        public string $message,
        public ?int $httpStatus = null,
    ) {}
}
