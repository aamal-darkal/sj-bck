<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReviewProviderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('providerProfile'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'account_status' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'required_if:account_status,rejected', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'account_status' => 'حالة الحساب',
            'review_note' => 'ملاحظة المراجعة',
        ];
    }
}
