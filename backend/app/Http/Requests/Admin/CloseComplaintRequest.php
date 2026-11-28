<?php

namespace App\Http\Requests\Admin;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * The admin note is shown to the tourist; rejecting needs one.
 */
class CloseComplaintRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('handle', $this->route('complaint'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:resolved,rejected'],
            'admin_note' => ['nullable', 'required_if:status,rejected', 'string', 'max:1000'],
        ];
    }
}
