<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\GroupTrip;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BookingSeeder extends Seeder
{
    /**
     * Number of tourist bookings per status. Two more bookings are made by tourism offices.
     */
    private const TOURIST_BOOKINGS = [
        'confirmed' => 8,
        'pending' => 5,
        'sending' => 3,
        'rejected' => 3,
        'cancel_requested' => 3,
        'cancelled' => 3,
        'failed' => 3,
    ];

    /**
     * Status transitions as [status, source, minutes after the booking was created].
     */
    private const HISTORY = [
        'sending' => [['sending', 'platform', 0]],
        'pending' => [['sending', 'platform', 0], ['pending', 'platform', 1]],
        'confirmed' => [['sending', 'platform', 0], ['pending', 'platform', 1], ['confirmed', 'provider_poll', 120]],
        'rejected' => [['sending', 'platform', 0], ['pending', 'platform', 1], ['rejected', 'provider_poll', 120]],
        'cancel_requested' => [['sending', 'platform', 0], ['pending', 'platform', 1], ['confirmed', 'provider_poll', 120], ['cancel_requested', 'tourist', 1440]],
        'cancelled' => [['sending', 'platform', 0], ['pending', 'platform', 1], ['confirmed', 'provider_poll', 120], ['cancel_requested', 'tourist', 1440], ['cancelled', 'provider_poll', 1500]],
        'failed' => [['sending', 'platform', 0], ['failed', 'platform', 15]],
    ];

    /**
     * Add the demo bookings once, only on services with a booking config.
     */
    public function run(): void
    {
        $tourists = TouristSeeder::tourists();

        if (Booking::whereIn('user_id', $tourists->modelKeys())->exists()) {
            return;
        }

        DB::transaction(function () use ($tourists): void {
            $this->createTouristBookings($tourists);
            $this->createOfficeBooking('office', 'دمشق القديمة ومعلولا', 'integrated', 'غرفة ثلاثية تطل على الباحة', 'pending');
            $this->createOfficeBooking('office.aleppo', 'حلب القديمة وقلعة سمعان', 'hotel.aleppo', 'غرفة عائلية تراثية', 'confirmed');
        });
    }

    /**
     * @param  Collection<int, User>  $tourists
     */
    private function createTouristBookings(Collection $tourists): void
    {
        $providerIds = array_map(fn ($provider): int => $provider->id, array_values(ProviderSeeder::profiles()));

        $services = Service::with(['fieldValues.field', 'periods'])
            ->whereIn('provider_id', $providerIds)
            ->whereHas('bookingConfig')
            ->orderBy('id')
            ->get()
            ->reject(fn (Service $service): bool => $this->fieldValue($service, 'start_date') !== null
                && Carbon::parse($this->fieldValue($service, 'start_date'))->lt(today()->addDays(20)))
            ->values();

        $index = 0;

        foreach (self::TOURIST_BOOKINGS as $status => $count) {
            for ($number = 0; $number < $count; $number++, $index++) {
                $service = $services[$index * 3 % $services->count()];
                $isPastStay = $status === 'confirmed' && $number % 2 === 0;
                $firstDay = $isPastStay ? today()->subDays(60 - $index * 3) : today()->addDays(20 + $index);

                $this->createBooking(
                    $tourists[$index % $tourists->count()],
                    $service,
                    $status,
                    $this->bookingDetails($service, $firstDay, $index),
                );
            }
        }
    }

    private function createOfficeBooking(string $officeKey, string $tripTitle, string $hotelKey, string $serviceName, string $status): void
    {
        $providers = ProviderSeeder::profiles();
        $office = $providers[$officeKey];
        $trip = GroupTrip::whereBelongsTo($office, 'provider')->where('title', $tripTitle)->sole();
        $service = $providers[$hotelKey]->services()->where('name', $serviceName)->with('fieldValues.field')->sole();
        $nights = max(1, (int) $trip->start_date->diffInDays($trip->end_date));

        $this->createBooking($office->user, $service, $status, [
            'group_trip_id' => $trip->id,
            'start_date' => $trip->start_date,
            'end_date' => $trip->start_date->copy()->addDays($nights),
            'persons' => (int) $this->fieldValue($service, 'capacity'),
            'quoted_price' => $service->price * $nights,
        ]);
    }

    /**
     * Compute consistent dates, persons and price from the service data.
     *
     * @return array{start_date: Carbon, end_date: Carbon, persons: int, quoted_price: float}
     */
    private function bookingDetails(Service $service, Carbon $firstDay, int $index): array
    {
        $price = (float) $service->price;
        $persons = 1;
        $units = 1;
        $startDate = $firstDay->copy();

        if ($this->fieldValue($service, 'start_date') !== null) {
            $startDate = Carbon::parse($this->fieldValue($service, 'start_date'));
            $endDate = Carbon::parse($this->fieldValue($service, 'end_date'));
        } elseif ($service->pricing_unit === 'per_night') {
            $units = 2 + $index % 3;
            $persons = min(1 + $index % 3, (int) $this->fieldValue($service, 'capacity'));
            $endDate = $startDate->copy()->addDays($units);
        } elseif ($service->pricing_unit === 'per_day') {
            $units = 3;
            $endDate = $startDate->copy()->addDays($units - 1);
        } elseif ($this->fieldValue($service, 'days_count') !== null) {
            $persons = $units = 1 + $index % 3;
            $endDate = $startDate->copy()->addDays((int) $this->fieldValue($service, 'days_count') - 1);
        } else {
            $slotDays = $service->periods->pluck('day_of_week')->filter(fn (?int $day): bool => $day !== null)->all();

            while (! in_array(($startDate->dayOfWeek + 1) % 7, $slotDays, true)) {
                $startDate->addDay();
            }

            $endDate = $startDate->copy()->addDays((int) $this->fieldValue($service, 'hospital_stay_days'));
            $units = $service->pricing_unit === 'per_session' ? (int) $this->fieldValue($service, 'sessions_count') : 1;
        }

        return ['start_date' => $startDate, 'end_date' => $endDate, 'persons' => $persons, 'quoted_price' => $price * $units];
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function createBooking(User $user, Service $service, string $status, array $details): void
    {
        $createdAt = match (true) {
            $details['start_date']->lt(today()) => $details['start_date']->copy()->subDays(10)->setTime(10, 0),
            $status === 'sending' => now()->subMinute(),
            $status === 'pending' => now()->subMinutes(30),
            default => now()->subDays(8),
        };

        $transitions = self::HISTORY[$status];

        $booking = Booking::factory()->withStatus($status)->create([
            ...$details,
            'user_id' => $user->id,
            'service_id' => $service->id,
            'created_at' => $createdAt,
            'updated_at' => $createdAt->copy()->addMinutes(end($transitions)[2]),
        ]);

        $previousStatus = null;

        foreach ($transitions as [$toStatus, $source, $minutes]) {
            $hasResponse = $source === 'provider_poll' || $toStatus === 'pending';

            $booking->statusHistory()->create([
                'from_status' => $previousStatus,
                'to_status' => $toStatus,
                'source' => $source,
                'raw_response' => $hasResponse ? ['reference' => $booking->external_reference, 'status' => $toStatus] : null,
                'created_at' => $createdAt->copy()->addMinutes($minutes),
            ]);

            $previousStatus = $toStatus;
        }
    }

    private function fieldValue(Service $service, string $fieldKey): ?string
    {
        return $service->fieldValues->firstWhere('field.field_key', $fieldKey)?->value;
    }
}
