<?php

namespace App\Http\Requests\Bookings;

use App\Models\Booking;
use App\Models\PlanItem;
use App\Models\Service;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * A booking for a service linked to a booking system, optionally for one of the tourist's plan items.
 * In medical and educational plans, other plan services wait until the anchor service booking is confirmed.
 */
class StoreBookingRequest extends FormRequest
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
            'service_id' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                if (! Service::query()->publiclyVisible()->bookable()->whereKey($value)->exists()) {
                    $fail('هذه الخدمة لا تقبل الحجز عبر المنصة.');
                }
            }],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'persons' => ['required', 'integer', 'min:1', 'max:50'],
            'plan_item_id' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->filled('plan_item_id')) {
                    return;
                }

                $item = $this->planItem();

                if (! $item || $item->plan->user_id !== $this->user()->id || $item->service_id !== $this->integer('service_id')) {
                    $validator->errors()->add('plan_item_id', 'عنصر الخطة لا يطابق هذه الخدمة.');

                    return;
                }

                if ($item->activeBooking()->exists()) {
                    $validator->errors()->add('plan_item_id', 'لهذا العنصر حجز قائم.');

                    return;
                }

                $plan = $item->plan;

                if ($plan->allowsAnchor() && $plan->anchor_service_id && $plan->anchor_service_id !== $item->service_id && ! $this->anchorIsConfirmed($plan->anchor_service_id)) {
                    $validator->errors()->add('service_id', "احجز الخدمة الأساسية «{$plan->anchorService->name}» وانتظر تأكيدها قبل حجز بقية خدمات الخطة.");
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
            'service_id' => 'الخدمة',
            'start_date' => 'تاريخ البداية',
            'end_date' => 'تاريخ النهاية',
            'persons' => 'عدد الأشخاص',
            'plan_item_id' => 'عنصر الخطة',
        ];
    }

    public function service(): Service
    {
        return Service::query()->findOrFail($this->integer('service_id'));
    }

    /**
     * @return array{start_date: Carbon, end_date: Carbon, persons: int, plan_item_id: ?int}
     */
    public function details(): array
    {
        return [
            'start_date' => Carbon::parse($this->validated('start_date')),
            'end_date' => Carbon::parse($this->validated('end_date')),
            'persons' => (int) $this->validated('persons'),
            'plan_item_id' => $this->filled('plan_item_id') ? $this->integer('plan_item_id') : null,
        ];
    }

    private function planItem(): ?PlanItem
    {
        return PlanItem::query()->with('plan.anchorService')->find($this->integer('plan_item_id'));
    }

    private function anchorIsConfirmed(int $anchorServiceId): bool
    {
        return Booking::query()
            ->whereBelongsTo($this->user())
            ->where('service_id', $anchorServiceId)
            ->where('status', 'confirmed')
            ->exists();
    }
}
