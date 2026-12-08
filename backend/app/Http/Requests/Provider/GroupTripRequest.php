<?php

namespace App\Http\Requests\Provider;

use App\Models\GroupTrip;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class GroupTripRequest extends FormRequest
{
    public function authorize(): Response
    {
        $trip = $this->route('trip');

        return $trip instanceof GroupTrip
            ? Gate::inspect('manage', $trip)
            : Gate::inspect('publish', GroupTrip::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'program' => ['required', 'string', 'max:5000'],
            'start_date' => ['required', 'date_format:Y-m-d', 'after:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'عنوان الرحلة',
            'program' => 'برنامج الرحلة',
            'start_date' => 'تاريخ البداية',
            'end_date' => 'تاريخ النهاية',
            'price' => 'السعر للشخص',
            'capacity' => 'السعة',
        ];
    }
}
