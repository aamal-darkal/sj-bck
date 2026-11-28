<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmailRequest extends FormRequest
{
    /**
     * Only an account whose email is still unverified may correct it.
     */
    public function authorize(): Response
    {
        return $this->user()->hasVerifiedEmail()
            ? Response::deny('بريدك الإلكتروني مؤكد، ولا يمكن تغييره.')
            : Response::allow();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::notIn([$this->user()->email]),
                'unique:users,email',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.not_in' => 'هذا هو بريدك الحالي.',
        ];
    }
}
