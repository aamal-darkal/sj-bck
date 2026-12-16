<?php

namespace App\Http\Requests\Bookings;

use App\Models\Booking;
use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\Service;
use App\Services\Booking\BookingAnswerService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

/**
 * A booking for a service linked to a booking system, optionally for one of the tourist's plan items.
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
        return PlanItem::query()->with('plan')->find($this->integer('plan_item_id'));
    }
}
