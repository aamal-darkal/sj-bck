<?php

namespace App\Http\Requests\Plans;

use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\Service;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Adds or edits a plan item. A stay is accommodation from day_no (check-in time) to end_day_no (check-out time);
 * other items are timed within one day and may not overlap each other or a commitment.
 */
class PlanItemRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manage', $this->plan());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $days = $this->plan()->duration_days;

        return [
            'item_type' => ['required', 'in:place,service,stay,free_time'],
            'day_no' => ['required', 'integer', 'min:1', 'max:'.$days],
            'end_day_no' => ['exclude_unless:item_type,stay', 'required', 'integer', 'gt:day_no', 'max:'.$days],
            'place_id' => ['exclude_unless:item_type,place', 'required', 'integer', Rule::exists('public_places', 'id')->where('is_active', true)],
            'service_id' => ['exclude_unless:item_type,service,stay', 'required', 'integer', $this->visibleServiceRule()],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->item() && $this->plan()->needsAnchor()) {
                    $validator->errors()->add('item_type', $this->plan()->trip_type === 'medical'
                        ? 'اختر المشفى أو المركز الطبي للخطة قبل إضافة أي شيء إليها.'
                        : 'اختر الجهة التعليمية للخطة قبل إضافة أي شيء إليها.');
                }
            },
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || $this->input('item_type') === 'stay') {
                    return;
                }

                [$start, $end] = [$this->input('start_time'), $this->input('end_time')];

                if ($end <= $start) {
                    $validator->errors()->add('end_time', 'يجب أن يكون وقت النهاية بعد وقت البداية.');

                    return;
                }

                $overlapping = $this->plan()->items()
                    ->where('day_no', $this->integer('day_no'))
                    ->where('item_type', '!=', 'stay')
                    ->when($this->item(), fn ($query, PlanItem $item) => $query->whereKeyNot($item->id))
                    ->get()
                    ->first(fn (PlanItem $other): bool => $start < substr($other->end_time, 0, 5) && substr($other->start_time, 0, 5) < $end);

                if ($overlapping) {
                    $validator->errors()->add('start_time', 'يتداخل هذا الوقت مع عنصر آخر في اليوم نفسه.');
                } elseif ($commitment = $this->plan()->overlappingCommitment($this->integer('day_no'), $start, $end)) {
                    $validator->errors()->add('start_time', "يتداخل هذا الوقت مع الموعد «{$commitment->title}» ({$commitment->startTime()}–{$commitment->endTime()}).");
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
            'item_type' => 'نوع العنصر',
            'day_no' => 'اليوم',
            'end_day_no' => 'يوم المغادرة',
            'place_id' => 'المكان',
            'service_id' => 'الخدمة',
            'start_time' => 'وقت البداية',
            'end_time' => 'وقت النهاية',
        ];
    }

    public function plan(): Plan
    {
        return $this->route('plan') ?? $this->item()->plan;
    }

    public function item(): ?PlanItem
    {
        return $this->route('plan_item');
    }

    private function visibleServiceRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! Service::query()->publiclyVisible()->whereKey($value)->exists()) {
                $fail('الخدمة المختارة غير متاحة.');
            }
        };
    }
}
