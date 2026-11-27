<?php

namespace App\Http\Requests\Provider;

use App\Models\Service;
use App\Models\ServicePeriod;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class ServicePeriodRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manage', $this->service());
    }

    /**
     * A period is weekly, a date range, or weekly within a date range.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', 'in:commitment,free'],
            'day_of_week' => ['nullable', 'integer', 'between:0,6', 'required_without:start_date'],
            'start_date' => ['nullable', 'date_format:Y-m-d', 'required_with:end_date'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'required_with:start_date', 'after_or_equal:start_date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Periods of the same kind on the same service may not overlap.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $schedule = [
                    'day_of_week' => $this->input('day_of_week') === null ? null : $this->integer('day_of_week'),
                    'start_date' => $this->input('start_date'),
                    'end_date' => $this->input('end_date'),
                    'start_time' => $this->input('start_time'),
                    'end_time' => $this->input('end_time'),
                ];

                $overlapping = $this->service()->periods()
                    ->where('kind', $this->input('kind'))
                    ->when($this->period(), fn ($query, ServicePeriod $period) => $query->whereKeyNot($period->id))
                    ->get()
                    ->first(fn (ServicePeriod $other): bool => ServicePeriod::schedulesOverlap($schedule, $other->schedule()));

                if ($overlapping) {
                    $validator->errors()->add('start_time', 'تتداخل هذه الفترة مع فترة أخرى من النوع نفسه لهذه الخدمة.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kind' => 'نوع الفترة',
            'day_of_week' => 'اليوم',
            'start_date' => 'تاريخ البداية',
            'end_date' => 'تاريخ النهاية',
            'start_time' => 'وقت البداية',
            'end_time' => 'وقت النهاية',
            'note' => 'الملاحظة',
        ];
    }

    public function service(): Service
    {
        return $this->route('service') ?? $this->period()->service;
    }

    private function period(): ?ServicePeriod
    {
        return $this->route('period');
    }
}
