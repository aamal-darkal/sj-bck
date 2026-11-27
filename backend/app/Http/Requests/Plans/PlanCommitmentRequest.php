<?php

namespace App\Http\Requests\Plans;

use App\Models\Plan;
use App\Models\PlanCommitment;
use App\Models\PlanItem;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * Adds or edits a manual commitment within one plan day; it may not overlap items or other commitments.
 */
class PlanCommitmentRequest extends FormRequest
{
    public function authorize(): Response
    {
        return $this->commitment() ? Gate::inspect('manage', $this->commitment()) : Gate::inspect('manage', $this->plan());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'kind' => ['required', 'in:medical_appointment,study_period,other'],
            'day_no' => ['required', 'integer', 'min:1', 'max:'.$this->plan()->duration_days],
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
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                [$day, $start, $end] = [$this->integer('day_no'), $this->input('start_time'), $this->input('end_time')];

                if ($end <= $start) {
                    $validator->errors()->add('end_time', 'يجب أن يكون وقت النهاية بعد وقت البداية.');

                    return;
                }

                $item = $this->plan()->items()->where('day_no', $day)->where('item_type', '!=', 'stay')->get()
                    ->first(fn (PlanItem $item): bool => $start < substr($item->end_time, 0, 5) && substr($item->start_time, 0, 5) < $end);

                if ($item) {
                    $validator->errors()->add('start_time', 'يتداخل هذا الوقت مع عنصر آخر في اليوم نفسه.');
                } elseif ($other = $this->plan()->overlappingCommitment($day, $start, $end, $this->commitment())) {
                    $validator->errors()->add('start_time', "يتداخل هذا الوقت مع الموعد «{$other->title}» ({$other->startTime()}–{$other->endTime()}).");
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
            'title' => 'عنوان الموعد',
            'kind' => 'نوع الموعد',
            'day_no' => 'اليوم',
            'start_time' => 'وقت البداية',
            'end_time' => 'وقت النهاية',
        ];
    }

    /**
     * @return array{title: string, kind: string, start_at: CarbonImmutable, end_at: CarbonImmutable}
     */
    public function commitmentAttributes(): array
    {
        $date = $this->plan()->dateOfDay($this->integer('day_no'));

        return [
            'title' => $this->validated('title'),
            'kind' => $this->validated('kind'),
            'start_at' => $date->setTimeFromTimeString($this->validated('start_time')),
            'end_at' => $date->setTimeFromTimeString($this->validated('end_time')),
        ];
    }

    public function plan(): Plan
    {
        return $this->route('plan') ?? $this->commitment()->plan;
    }

    public function commitment(): ?PlanCommitment
    {
        return $this->route('plan_commitment');
    }
}
