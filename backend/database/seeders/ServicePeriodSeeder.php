<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ServicePeriodSeeder extends Seeder
{
    /**
     * Weekly study days: Sunday to Thursday (0 = Saturday).
     */
    private const STUDY_DAYS = [1, 2, 3, 4, 5];

    /**
     * Weekly days off of study programs: Friday and Saturday.
     */
    private const DAYS_OFF = [6, 0];

    /**
     * Weekly days and start times of medical appointment slots.
     */
    private const APPOINTMENT_SLOTS = [1 => '09:30', 3 => '11:00', 5 => '13:30'];

    private const MEDICAL_CATEGORIES = ['hospital', 'medical_center', 'dental', 'cosmetic', 'physio'];

    /**
     * Add the fixed commitments of medical and educational demo services that have none yet.
     */
    public function run(): void
    {
        $categories = require database_path('seeders/data/categories.php');
        $medicalNames = array_map(fn (string $code): string => $categories[$code]['name'], self::MEDICAL_CATEGORIES);

        foreach (ProviderSeeder::profiles() as $provider) {
            $services = $provider->services()->doesntHave('periods')->with(['fieldValues.field', 'template.category'])->get();

            foreach ($services as $service) {
                $values = $service->fieldValues->pluck('value', 'field.field_key');

                DB::transaction(function () use ($service, $values, $medicalNames): void {
                    if (in_array($service->template->category->name, $medicalNames, true)) {
                        $this->createAppointmentSlots($service);
                    } elseif ($values->has('start_date') && $values->has('end_date')) {
                        $this->createStudyPeriods($service, $values);
                    }
                });
            }
        }
    }

    private function createAppointmentSlots(Service $service): void
    {
        foreach (self::APPOINTMENT_SLOTS as $day => $startTime) {
            $service->periods()->create([
                'kind' => 'commitment',
                'day_of_week' => $day,
                'start_time' => $startTime,
                'end_time' => Carbon::parse($startTime)->addMinutes($service->estimated_duration_minutes ?? 60)->format('H:i'),
                'note' => 'موعد متاح للخدمة',
            ]);
        }
    }

    /**
     * @param  Collection<string, string>  $values
     */
    private function createStudyPeriods(Service $service, Collection $values): void
    {
        $startDate = $values['start_date'];
        $endDate = $values['end_date'];
        $startTime = $values['class_start_time'] ?? '08:30';
        $dailyMinutes = $values->has('hours_per_week') ? (int) round($values['hours_per_week'] * 60 / count(self::STUDY_DAYS)) : 360;

        foreach (self::STUDY_DAYS as $day) {
            $service->periods()->create([
                'kind' => 'commitment',
                'day_of_week' => $day,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'start_time' => $startTime,
                'end_time' => Carbon::parse($startTime)->addMinutes($dailyMinutes)->format('H:i'),
                'note' => 'دوام البرنامج',
            ]);
        }

        foreach (self::DAYS_OFF as $day) {
            $service->periods()->create([
                'kind' => 'free',
                'day_of_week' => $day,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'start_time' => '00:00',
                'end_time' => '23:59',
                'note' => 'عطلة أسبوعية',
            ]);
        }

        foreach (require database_path('seeders/data/holidays.php') as $holiday) {
            if ($holiday['start_date'] > $endDate || $holiday['end_date'] < $startDate) {
                continue;
            }

            $service->periods()->create([
                'kind' => 'free',
                'start_date' => max($holiday['start_date'], $startDate),
                'end_date' => min($holiday['end_date'], $endDate),
                'start_time' => '00:00',
                'end_time' => '23:59',
                'note' => $holiday['note'],
            ]);
        }
    }
}
