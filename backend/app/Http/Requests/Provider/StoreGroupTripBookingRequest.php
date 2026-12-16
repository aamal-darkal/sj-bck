<?php

namespace App\Http\Requests\Provider;

use App\Models\GroupTrip;
use App\Models\Service;
use App\Services\Booking\BookingAnswerService;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

/**
 * A booking an office makes for its group trip: a visible, bookable service of another provider,
 * on dates inside the trip and not in the past, for up to 500 persons.
 */
class StoreGroupTripBookingRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('manage', $this->route('trip'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'service_id' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail): void {
                $service = Service::query()->publiclyVisible()->bookable()->find($value);

                if ($service === null) {
                    $fail('هذه الخدمة لا تقبل الحجز عبر المنصة.');
                } elseif ($service->provider_id === $this->user()->providerProfile->id) {
                    $fail('لا يمكن حجز خدمة من خدمات مكتبك.');
                }
            }],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'persons' => ['required', 'integer', 'min:1', 'max:500'],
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

                /** @var GroupTrip $trip */
                $trip = $this->route('trip');

                if (Carbon::parse($this->validated('start_date'))->lt($trip->start_date) || Carbon::parse($this->validated('end_date'))->gt($trip->end_date)) {
                    $validator->errors()->add('start_date', 'يجب أن يقع الحجز ضمن تواريخ الرحلة ('.$trip->start_date->toDateString().' إلى '.$trip->end_date->toDateString().').');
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
            'answers' => 'بيانات الحجز',
            ...app(BookingAnswerService::class)->attributes($this->bookedService()),
        ];
    }

    public function service(): Service
    {
        return Service::query()->findOrFail($this->integer('service_id'));
    }

    /**
     * @return array<int, array{key: string, label: string, type: string, value: mixed}>
     */
    public function answers(): array
    {
        return app(BookingAnswerService::class)->snapshot($this->bookedService(), (array) $this->validated('answers', []));
    }

    private function bookedService(): ?Service
    {
        return Service::query()->with('bookingConfig')->find($this->integer('service_id'));
    }
}
