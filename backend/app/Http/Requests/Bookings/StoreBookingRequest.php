<?php

namespace App\Http\Requests\Bookings;

use App\Http\Requests\Plans\PlanRequest;
use App\Models\Booking;
use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\Service;
use App\Services\Booking\BookingAnswerService;
use App\Services\Booking\BookingPlanService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * A booking for a service linked to a booking system, optionally for one of the tourist's plan items.
 * In medical and educational plans, other plan services wait until the anchor service booking is confirmed.
 * The tourist also answers the extra fields the provider defined for the service.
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
            'plan_id' => ['nullable', 'integer'],
            'create_plan' => ['nullable', 'boolean', 'prohibits:plan_item_id,plan_id'],
            ...app(BookingAnswerService::class)->rules($this->bookedService()),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $unknown = app(BookingAnswerService::class)->unknownKeys($this->bookedService(), (array) $this->input('answers', []));

                if ($unknown !== []) {
                    $validator->errors()->add('answers', 'هذه الحقول غير مطلوبة لهذه الخدمة: '.implode('، ', $unknown));
                }
            },
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->createsPlan()) {
                    $days = BookingPlanService::days(Carbon::parse($this->input('start_date')), Carbon::parse($this->input('end_date')));

                    if ($days > PlanRequest::MAX_DAYS) {
                        $validator->errors()->add('end_date', 'أقصى مدة للحجز مع إنشاء خطة هي '.PlanRequest::MAX_DAYS.' يوماً.');
                    }

                    return;
                }

                if ($this->filled('plan_id') && ! $this->filled('plan_item_id')) {
                    $this->validateChosenEntityBooking($validator);

                    return;
                }

                if (! $this->filled('plan_item_id')) {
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

                if ($plan->allowsAnchor() && $plan->anchor_service_id && $plan->anchor_service_id !== $item->service_id && ! $this->anchorIsConfirmed($plan, $plan->anchor_service_id)) {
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
            'plan_id' => 'الخطة',
            'create_plan' => 'إنشاء خطة',
            'answers' => 'بيانات الحجز',
            ...app(BookingAnswerService::class)->attributes($this->bookedService()),
        ];
    }

    public function service(): Service
    {
        return Service::query()->findOrFail($this->integer('service_id'));
    }

    private function bookedService(): ?Service
    {
        return Service::query()->with('bookingConfig')->find($this->integer('service_id'));
    }

    /**
     * @return array{start_date: Carbon, end_date: Carbon, persons: int, plan_item_id: ?int, plan_id: ?int, answers: array<int, array<string, mixed>>}
     */
    public function details(): array
    {
        return [
            'start_date' => Carbon::parse($this->validated('start_date')),
            'end_date' => Carbon::parse($this->validated('end_date')),
            'persons' => (int) $this->validated('persons'),
            'plan_item_id' => $this->filled('plan_item_id') ? $this->integer('plan_item_id') : null,
            'plan_id' => $this->filled('plan_item_id') ? $this->planItem()?->plan_id : ($this->filled('plan_id') ? $this->integer('plan_id') : null),
            'answers' => app(BookingAnswerService::class)->snapshot($this->bookedService(), (array) $this->validated('answers', [])),
        ];
    }

    /**
     * Booking from a service page: the platform creates a plan holding only this booking.
     */
    public function createsPlan(): bool
    {
        return $this->boolean('create_plan');
    }

    /**
     * A plan's chosen entity is booked on its own, without a plan item.
     */
    private function validateChosenEntityBooking(Validator $validator): void
    {
        $plan = Plan::query()->find($this->integer('plan_id'));

        if (! $plan || $plan->user_id !== $this->user()->id || $plan->anchor_service_id !== $this->integer('service_id')) {
            $validator->errors()->add('plan_id', 'هذه الخدمة ليست الخدمة الأساسية لهذه الخطة.');

            return;
        }

        if ($plan->bookings()->where('service_id', $plan->anchor_service_id)->whereIn('status', Booking::ACTIVE)->exists()) {
            $validator->errors()->add('plan_id', 'لهذه الخدمة حجز قائم في الخطة.');
        }
    }

    private function planItem(): ?PlanItem
    {
        return PlanItem::query()->with('plan.anchorService')->find($this->integer('plan_item_id'));
    }

    /**
     * Only a confirmed booking of this plan counts. Older chosen-entity bookings were never linked to a plan
     * (no plan, no plan item); they still count for the tourist's plans.
     */
    private function anchorIsConfirmed(Plan $plan, int $anchorServiceId): bool
    {
        return Booking::query()
            ->whereBelongsTo($this->user())
            ->where('service_id', $anchorServiceId)
            ->where('status', 'confirmed')
            ->where(fn ($query) => $query->where('plan_id', $plan->id)->orWhere(fn ($query) => $query->whereNull('plan_id')->whereNull('plan_item_id')))
            ->exists();
    }
}
