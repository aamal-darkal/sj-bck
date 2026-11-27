<?php

namespace App\Http\Requests\Provider;

use App\Rules\PublicBookingUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The provider's booking system: base URL, status and cancel paths (with {reference}), methods and token.
 * The token is required the first time; left empty later, the saved one is kept.
 */
class IntegrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $hasIntegration = $this->user()->providerProfile->integration()->exists();
        $path = ['string', 'max:255', 'starts_with:/', 'regex:/\{reference\}/'];

        return [
            'base_url' => ['required', 'string', 'max:255', new PublicBookingUrl],
            'status_path' => ['required', ...$path],
            'status_method' => ['required', 'in:GET,POST'],
            'cancel_path' => ['nullable', ...$path],
            'cancel_method' => ['required_with:cancel_path', 'nullable', 'in:POST,PUT,PATCH,DELETE'],
            'auth_token' => [$hasIntegration ? 'nullable' : 'required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status_path.regex' => 'يجب أن يحتوي المسار على {reference} مكان رقم الحجز.',
            'cancel_path.regex' => 'يجب أن يحتوي المسار على {reference} مكان رقم الحجز.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'base_url' => 'العنوان الأساسي',
            'status_path' => 'مسار الاستعلام',
            'status_method' => 'طريقة الاستعلام',
            'cancel_path' => 'مسار الإلغاء',
            'cancel_method' => 'طريقة الإلغاء',
            'auth_token' => 'رمز المصادقة',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $settings = [
            'base_url' => rtrim($this->validated('base_url'), '/'),
            'status_path' => $this->validated('status_path'),
            'status_method' => $this->validated('status_method'),
            'cancel_path' => $this->validated('cancel_path'),
            'cancel_method' => $this->validated('cancel_method') ?? 'POST',
        ];

        if (filled($this->validated('auth_token'))) {
            $settings['auth_token'] = $this->validated('auth_token');
        }

        return $settings;
    }
}
