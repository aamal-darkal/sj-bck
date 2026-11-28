<?php

namespace App\Http\Requests\Admin;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ReviewProviderRequest extends FormRequest
{
    /**
     * Gate::inspect keeps the policy's Arabic reason in the 403 answer.
     */
    public function authorize(): Response
    {
        return Gate::inspect('review', $this->route('providerProfile'));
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
