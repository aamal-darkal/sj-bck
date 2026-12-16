<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransportModeRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255', Rule::unique('transport_modes', 'name')->ignore($this->route('transport_mode'))],
            'price_per_km' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }
}
