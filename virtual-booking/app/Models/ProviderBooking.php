<?php

namespace App\Models;

use Database\Factories\ProviderBookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A booking request received by one of the hosted providers. It stays "pending" until someone confirms
 * or rejects it on its provider's page; the customer side may cancel it while it is pending or confirmed.
 */
#[Fillable([
    'reference', 'provider_code', 'service_code', 'idempotency_key', 'customer_name', 'customer_email', 'customer_phone',
    'start_date', 'end_date', 'persons', 'extra', 'status',
])]
class ProviderBooking extends Model
{
    /** @use HasFactory<ProviderBookingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'extra' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Provider, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'provider_code', 'slug');
    }

    public static function newReference(): string
    {
        return 'VBP-'.strtoupper(Str::random(10));
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['pending', 'confirmed'], true);
    }

    /**
     * @return array{reference: string, status: string}
     */
    public function toApi(): array
    {
        return ['reference' => $this->reference, 'status' => $this->status];
    }
}
