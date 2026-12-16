<?php

namespace App\Services\Booking;

use App\Models\Service;
use App\Models\ServiceBookingConfig;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * The extra fields a provider asks the tourist for when booking one of its services: the validation rules built
 * from the provider's definition, and the snapshot kept in the booking (key, label, type and value as they were
 * when it was made, so later changes to the definition never alter a booking).
 */
class BookingAnswerService
{
    /**
     * @return array<int, array{key: string, label: string, type: string, required: bool, options?: array<int, string>}>
     */
    public function fields(?Service $service): array
    {
        return $service?->bookingConfig?->booking_fields ?? [];
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(?Service $service): array
    {
        $rules = ['answers' => ['nullable', 'array']];

        foreach ($this->fields($service) as $field) {
            $rules["answers.{$field['key']}"] = [$field['required'] ? 'required' : 'nullable', ...$this->typeRules($field)];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(?Service $service): array
    {
        return collect($this->fields($service))->mapWithKeys(fn (array $field): array => ["answers.{$field['key']}" => $field['label']])->all();
    }

    /**
     * @param  array<string, mixed>  $answers
     * @return array<int, string>
     */
    public function unknownKeys(?Service $service, array $answers): array
    {
        return array_values(array_diff(array_keys($answers), array_column($this->fields($service), 'key')));
    }

    /**
     * The answered fields in the order the provider defined them; an unanswered optional field is left out.
     *
     * @param  array<string, mixed>  $answers  already validated
     * @return array<int, array{key: string, label: string, type: string, value: mixed}>
     */
    public function snapshot(?Service $service, array $answers): array
    {
        $snapshot = [];

        foreach ($this->fields($service) as $field) {
            $value = $answers[$field['key']] ?? null;

            if ($value === null || $value === '') {
                continue;
            }

            $snapshot[] = [
                'key' => $field['key'],
                'label' => $field['label'],
                'type' => $field['type'],
                'value' => match ($field['type']) {
                    'number' => $value + 0,
                    'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                    default => (string) $value,
                },
            ];
        }

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<int, ValidationRule|string>
     */
    private function typeRules(array $field): array
    {
        return match ($field['type']) {
            'number' => ['numeric', 'between:-999999999,999999999'],
            'date' => ['date_format:Y-m-d'],
            'boolean' => ['boolean'],
            'select' => ['string', Rule::in($field['options'] ?? [])],
            default => ['string', 'max:'.ServiceBookingConfig::MAX_BOOKING_TEXT_LENGTH],
        };
    }
}
