<?php

namespace App\Http\Requests\Plans;

use App\Models\Plan;
use App\Models\PlanCommitment;
use App\Rules\WithinSyria;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class PlanRequest extends FormRequest
{
    public const MAX_DAYS = 30;

    public function authorize(): bool|Response
    {
        return $this->plan() === null ? true : Gate::inspect('manage', $this->plan());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'trip_type' => ['required', 'in:tourism,medical,educational'],
            'start_date' => ['required', 'date_format:Y-m-d', $this->plan() ? 'date' : 'after_or_equal:today'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:'.self::MAX_DAYS],
            'travellers' => ['required', 'integer', 'min:1', 'max:50'],
            'budget' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'transport_mode_id' => ['nullable', 'integer', 'exists:transport_modes,id'],
            'start_latitude' => ['nullable', 'required_with:start_longitude', 'numeric', new WithinSyria('latitude')],
            'start_longitude' => ['nullable', 'required_with:start_latitude', 'numeric', new WithinSyria('longitude')],
        ];
    }

    /**
     * A plan cannot be shortened while items or the start of the treatment sit on the days that would be removed, and
     * its dates cannot move away from manual commitments (real appointments keep their dates).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->plan() || $validator->errors()->has('duration_days')) {
                    return;
                }

                $days = $this->integer('duration_days');
                $blocked = $this->plan()->items()->get()
                    ->filter(fn ($item): bool => $item->lastDay() > $days)
                    ->map(fn ($item): int => $item->lastDay())
                    ->unique()
                    ->sort()
                    ->values();

                if ($blocked->isNotEmpty()) {
                    $validator->errors()->add('duration_days', 'انقل أو احذف عناصر الأيام '.$blocked->implode('، ').' قبل تقصير الخطة.');
                } elseif ($this->input('trip_type') === 'medical' && $this->plan()->treatment_day > $days) {
                    $validator->errors()->add('duration_days', "يبدأ العلاج في اليوم {$this->plan()->treatment_day}؛ غيّر يوم بدئه قبل تقصير الخطة.");
                }
            },
            function (Validator $validator): void {
                if (! $this->plan() || $validator->errors()->hasAny(['start_date', 'duration_days'])) {
                    return;
                }

                $from = CarbonImmutable::parse($this->input('start_date'))->startOfDay();
                $to = $from->addDays($this->integer('duration_days') - 1)->endOfDay();
                $outside = $this->plan()->commitments()->where('source', 'manual')->get()
                    ->first(fn (PlanCommitment $commitment): bool => $commitment->start_at->lt($from) || $commitment->end_at->gt($to));

                if ($outside) {
                    $field = $this->input('start_date') !== $this->plan()->start_date->toDateString() ? 'start_date' : 'duration_days';
                    $validator->errors()->add($field, "الموعد «{$outside->title}» في {$outside->start_at->toDateString()} سيقع خارج الرحلة؛ عدّله أو احذفه أولاً.");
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
            'title' => 'عنوان الخطة',
            'trip_type' => 'نوع الرحلة',
            'start_date' => 'تاريخ البداية',
            'duration_days' => 'مدة الرحلة',
            'travellers' => 'عدد المسافرين',
            'budget' => 'الميزانية',
            'transport_mode_id' => 'نمط التنقل',
            'start_latitude' => 'خط عرض نقطة البداية',
            'start_longitude' => 'خط طول نقطة البداية',
        ];
    }

    public function plan(): ?Plan
    {
        return $this->route('plan');
    }
}
