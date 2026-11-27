<?php

namespace App\Services\Booking;

/**
 * A validated answer from a provider's booking system.
 */
final readonly class ProviderAnswer
{
    /**
     * @param  'pending'|'confirmed'|'rejected'|'cancelled'  $status
     * @param  array<string, mixed>  $raw  the response body, kept in the status history
     */
    public function __construct(
        public ?string $reference,
        public string $status,
        public array $raw,
    ) {}
}
