<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_id', 'create_path', 'http_method', 'request_schema', 'response_schema'])]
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

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'request_schema' => 'array',
            'response_schema' => 'array',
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
