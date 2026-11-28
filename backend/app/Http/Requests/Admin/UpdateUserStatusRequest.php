<?php

namespace App\Http\Requests\Admin;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateUserStatusRequest extends FormRequest
{
    /**
     * Gate::inspect keeps the policy's Arabic reason in the 403 answer.
     */
    public function authorize(): Response
    {
        return Gate::inspect('updateStatus', $this->route('user'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:active,blocked'],
        ];
    }
}
