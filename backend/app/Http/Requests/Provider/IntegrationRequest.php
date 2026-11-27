<?php

namespace App\Http\Requests\Provider;

use App\Rules\PublicBookingUrl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The provider's booking system: base URL, status and cancel paths (with {reference}), methods and token.
 * The token is required the first time. Later, an empty token keeps the saved one; only remove_token=true removes it.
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
            'auth_token' => [$hasIntegration ? 'nullable' : 'required', 'prohibited_if_accepted:remove_token', 'string', 'max:1000'],
            'remove_token' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status_path.regex' => 'يجب أن يحتوي المسار على {reference} مكان رقم الحجز.',
            'auth_token.prohibited_if_accepted' => 'لا يمكن إدخال رمز جديد وإزالة الرمز في الطلب نفسه.',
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

        if ($this->boolean('remove_token')) {
            $settings['auth_token'] = null;
        } elseif (filled($this->validated('auth_token'))) {
            $settings['auth_token'] = $this->validated('auth_token');
        }

        return $settings;
    }
}
