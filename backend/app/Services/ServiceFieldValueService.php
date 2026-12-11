<?php

namespace App\Services;

use App\Models\Service;
use App\Models\ServiceTemplate;
use App\Models\TemplateField;
use Illuminate\Validation\Rule;

/**
 * Validates, stores and reads the values a service gives to its template's fields.
 * Values are stored as text: booleans as "1"/"0", dates as Y-m-d, times as H:i.
 */
class ServiceFieldValueService
{
    /**
     * Validation rules for the "values" object, one entry per template field.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(ServiceTemplate $template): array
    {
        return $template->fields
            ->mapWithKeys(fn (TemplateField $field): array => [
                "values.{$field->field_key}" => [$field->is_required ? 'required' : 'nullable', ...$this->typeRules($field)],
            ])
            ->all();
    }

    /**
     * Field labels, so validation messages name the field the provider sees.
     *
     * @return array<string, string>
     */
    public function attributes(ServiceTemplate $template): array
    {
        return $template->fields
            ->mapWithKeys(fn (TemplateField $field): array => ["values.{$field->field_key}" => $field->label])
            ->all();
    }

    /**
     * Keys in the submitted values that the template does not define.
     *
     * @param  array<string, mixed>  $values
     * @return array<int, string>
     */
    public function unknownKeys(ServiceTemplate $template, array $values): array
    {
        return array_values(array_diff(array_keys($values), $template->fields->pluck('field_key')->all()));
    }

    /**
     * Saves the given values; an empty value removes the stored one.
     *
     * @param  array<string, mixed>  $values
     */
    public function sync(Service $service, array $values): void
    {
        foreach ($service->template->fields as $field) {
            $value = $values[$field->field_key] ?? null;

            if ($value === null || $value === '') {
                $service->fieldValues()->where('field_id', $field->id)->delete();

                continue;
            }

            $service->fieldValues()->updateOrCreate(['field_id' => $field->id], ['value' => $this->toStored($field, $value)]);
        }
    }

    /**
     * The stored values keyed by field key, typed by each field's data type.
     *
     * @return array<string, mixed>
     */
    public function present(Service $service): array
    {
        $stored = $service->fieldValues->keyBy('field_id');

        return $service->template->fields
            ->mapWithKeys(function (TemplateField $field) use ($stored): array {
                $value = $stored->get($field->id)?->value;

                return [$field->field_key => $value === null ? null : $this->fromStored($field, $value)];
            })
            ->all();
    }

    /**
     * The filled fields with their labels, in template order, as tourists read them.
     *
     * @return array<int, array{label: string, type: string, value: mixed}>
     */
    public function filled(Service $service): array
    {
        $values = $this->present($service);

        return $service->template->fields
            ->filter(fn (TemplateField $field): bool => $values[$field->field_key] !== null)
            ->map(fn (TemplateField $field): array => ['label' => $field->label, 'type' => $field->data_type, 'value' => $values[$field->field_key]])
            ->values()
            ->all();
    }

    /**
     * @return array<int, mixed>
     */
    private function typeRules(TemplateField $field): array
    {
        return match ($field->data_type) {
            'number' => ['numeric'],
            'boolean' => ['boolean'],
            'date' => ['date_format:Y-m-d'],
            'time' => ['date_format:H:i'],
            'select' => [Rule::in($field->options ?? [])],
            'url' => ['url', 'max:2048'],
            default => ['string', 'max:2000'],
        };
    }

    private function toStored(TemplateField $field, mixed $value): string
    {
        return match ($field->data_type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            default => (string) $value,
        };
    }

    private function fromStored(TemplateField $field, string $value): mixed
    {
        return match ($field->data_type) {
            'number' => $value + 0,
            'boolean' => $value === '1',
            default => $value,
        };
    }
}
