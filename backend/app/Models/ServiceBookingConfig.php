<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_id', 'create_path', 'http_method', 'request_schema', 'response_schema', 'booking_fields'])]
class ServiceBookingConfig extends Model
{
    /**
     * The request fields the platform can fill, with their types. customer_phone is optional:
     * it is sent only when the tourist has a primary phone contact.
     */
    public const REQUEST_FIELDS = [
        'customer_name' => 'string',
        'customer_email' => 'string',
        'customer_phone' => 'string',
        'start_date' => 'date',
        'end_date' => 'date',
        'persons' => 'integer',
    ];

    public const OPTIONAL_REQUEST_FIELDS = ['customer_phone'];

    /** Types of the extra fields a provider asks the tourist for. */
    public const BOOKING_FIELD_TYPES = ['text', 'number', 'date', 'select', 'boolean'];

    public const MAX_BOOKING_FIELDS = 10;

    public const MAX_BOOKING_FIELD_OPTIONS = 20;

    public const MAX_BOOKING_TEXT_LENGTH = 500;

    /**
     * Keys a provider-defined field cannot use: the platform's own request fields and the answer's required fields.
     *
     * @return array<int, string>
     */
    public static function reservedFieldKeys(): array
    {
        return [...array_keys(self::REQUEST_FIELDS), 'reference', 'status'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'request_schema' => 'array',
            'response_schema' => 'array',
            'booking_fields' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
