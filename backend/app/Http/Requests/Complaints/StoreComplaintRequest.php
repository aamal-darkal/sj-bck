<?php

namespace App\Http\Requests\Complaints;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreComplaintRequest extends FormRequest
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
        return [
            'service_id' => ['nullable', 'required_without:provider_id', 'integer'],
            'provider_id' => ['nullable', 'required_without:service_id', 'integer'],
            'reason_id' => ['required', 'integer', 'exists:complaint_reasons,id'],
            'text' => ['required', 'string', 'max:255'],
        ];
    }
}
