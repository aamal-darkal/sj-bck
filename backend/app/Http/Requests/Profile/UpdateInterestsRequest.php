<?php

namespace App\Http\Requests\Profile;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The tourist's yes/no answers; interests left out become unanswered.
 */
class UpdateInterestsRequest extends FormRequest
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
            'answers' => ['present', 'array', 'max:200'],
            'answers.*.interest_id' => ['required', 'integer', 'distinct', Rule::exists('interests', 'id')->where('is_active', true)],
            'answers.*.answer' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['answers' => 'الإجابات', 'answers.*.interest_id' => 'الاهتمام', 'answers.*.answer' => 'الإجابة'];
    }
}
