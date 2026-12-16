<?php

namespace App\Http\Requests\Provider;

use App\Models\Service;
use App\Models\ServiceBookingConfig;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * How one service is booked: the create path and method, which of the platform's fields to send,
 * any extra fields the answer has besides the required reference and status, and the extra fields the tourist fills in.
 */
class BookingConfigRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manage', $this->service());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'create_path' => ['required', 'string', 'max:255', 'starts_with:/'],
            'http_method' => ['required', 'in:POST,PUT'],
            'request_fields' => ['required', 'array', 'min:1'],
            'request_fields.*' => ['distinct', Rule::in(array_keys(ServiceBookingConfig::REQUEST_FIELDS))],
            'response_fields' => ['nullable', 'array', 'max:10'],
            'response_fields.*.name' => ['required', 'distinct', 'regex:/^[a-z][a-z0-9_]{0,49}$/', 'not_in:reference,status'],
            'response_fields.*.type' => ['required', 'in:string,integer,date'],
            'booking_fields' => ['nullable', 'array', 'max:'.ServiceBookingConfig::MAX_BOOKING_FIELDS],
            'booking_fields.*.key' => ['required', 'distinct', 'regex:/^[a-z][a-z0-9_]{0,49}$/', Rule::notIn(ServiceBookingConfig::reservedFieldKeys())],
            'booking_fields.*.label' => ['required', 'string', 'max:255'],
            'booking_fields.*.type' => ['required', Rule::in(ServiceBookingConfig::BOOKING_FIELD_TYPES)],
            'booking_fields.*.required' => ['required', 'boolean'],
            'booking_fields.*.options' => ['exclude_unless:booking_fields.*.type,select', 'required', 'array', 'min:1', 'max:'.ServiceBookingConfig::MAX_BOOKING_FIELD_OPTIONS],
            'booking_fields.*.options.*' => ['required', 'string', 'max:255', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'response_fields.*.name.regex' => 'اسم الحقل بأحرف إنجليزية صغيرة وأرقام وشرطة سفلية، ويبدأ بحرف.',
            'response_fields.*.name.not_in' => 'الحقلان reference و status مطلوبان دائماً ولا حاجة لإضافتهما.',
            'booking_fields.*.key.regex' => 'مفتاح الحقل بأحرف إنجليزية صغيرة وأرقام وشرطة سفلية، ويبدأ بحرف.',
            'booking_fields.*.key.not_in' => 'هذا المفتاح تستخدمه المنصة، اختر مفتاحاً آخر.',
            'booking_fields.max' => 'أقصى عدد للحقول الإضافية '.ServiceBookingConfig::MAX_BOOKING_FIELDS.'.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'create_path' => 'مسار إنشاء الحجز',
            'http_method' => 'طريقة الإرسال',
            'request_fields' => 'حقول الطلب',
            'request_fields.*' => 'حقل الطلب',
            'response_fields.*.name' => 'اسم الحقل',
            'response_fields.*.type' => 'نوع الحقل',
            'booking_fields' => 'حقول الحجز الإضافية',
            'booking_fields.*.key' => 'مفتاح الحقل',
            'booking_fields.*.label' => 'عنوان الحقل',
            'booking_fields.*.type' => 'نوع الحقل',
            'booking_fields.*.required' => 'إلزامي',
            'booking_fields.*.options' => 'الخيارات',
            'booking_fields.*.options.*' => 'الخيار',
        ];
    }

    /**
     * @return array{create_path: string, http_method: string, request_schema: array<string, string>, response_schema: array<string, string>, booking_fields: array<int, array<string, mixed>>}
     */
    public function config(): array
    {
        $extra = collect($this->validated('response_fields') ?? [])->mapWithKeys(fn (array $field): array => [$field['name'] => $field['type']]);

        return [
            'create_path' => $this->validated('create_path'),
            'http_method' => $this->validated('http_method'),
            'request_schema' => array_intersect_key(ServiceBookingConfig::REQUEST_FIELDS, array_flip($this->validated('request_fields'))),
            'response_schema' => ['reference' => 'string', 'status' => 'string', ...$extra->all()],
            'booking_fields' => collect($this->validated('booking_fields') ?? [])
                ->map(fn (array $field): array => [
                    'key' => $field['key'],
                    'label' => $field['label'],
                    'type' => $field['type'],
                    'required' => (bool) $field['required'],
                    ...($field['type'] === 'select' ? ['options' => array_values($field['options'])] : []),
                ])
                ->values()
                ->all(),
        ];
    }

    public function service(): Service
    {
        return $this->route('service');
    }
}
