<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    private const MAX_EXTRA_FIELDS = 10;

    private const MAX_EXTRA_LENGTH = 500;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'persons' => ['required', 'integer', 'min:1', 'max:500'],
        ];
    }

    /**
     * Besides the fixed fields above, a provider may ask the tourist for fields of its own; they arrive as
     * extra top-level keys. A few simple values are kept and shown to the provider.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $extra = $this->extra();

                if (count($extra) > self::MAX_EXTRA_FIELDS) {
                    $validator->errors()->add('extra', 'Too many extra fields.');
                }

                foreach ($extra as $key => $value) {
                    $valid = preg_match('/^[a-z][a-z0-9_]{0,49}$/', (string) $key) === 1
                        && (is_bool($value) || is_int($value) || is_float($value) || (is_string($value) && mb_strlen($value) <= self::MAX_EXTRA_LENGTH));

                    if (! $valid) {
                        $validator->errors()->add((string) $key, 'The extra field is not valid.');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function extra(): array
    {
        return $this->except(array_keys($this->rules()));
    }

    public function idempotencyKey(): ?string
    {
        $key = trim((string) $this->header('Idempotency-Key'));

        return $key === '' ? null : $key;
    }
}
