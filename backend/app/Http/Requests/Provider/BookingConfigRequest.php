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
 * and any extra fields the answer has besides the required reference and status.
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
        ];
    }

    /**
     * @return array{create_path: string, http_method: string, request_schema: array<string, string>, response_schema: array<string, string>}
     */
    public function config(): array
    {
        $extra = collect($this->validated('response_fields') ?? [])->mapWithKeys(fn (array $field): array => [$field['name'] => $field['type']]);

        return [
            'create_path' => $this->validated('create_path'),
            'http_method' => $this->validated('http_method'),
            'request_schema' => array_intersect_key(ServiceBookingConfig::REQUEST_FIELDS, array_flip($this->validated('request_fields'))),
            'response_schema' => ['reference' => 'string', 'status' => 'string', ...$extra->all()],
        ];
    }

    public function service(): Service
    {
        return $this->route('service');
    }
}
