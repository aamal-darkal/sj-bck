<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PublicPlace;
use App\Models\Service;
use App\Models\TransportMode;
use App\Models\User;
use App\Services\CostCalculator;
use App\Services\Distance\DistanceService;
use App\Services\PlanCommitments;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PlanSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Add, once, the fixed test tourist's plans: tourism (one of them past), medical and educational.
     */
    public function run(): void
    {
        $this->refuseProduction();

        $tourist = User::where('email', 'tourist@smartjourney.test')->sole();

        if ($tourist->plans()->exists()) {
            return;
        }

        DB::transaction(function () use ($tourist): void {
            $plans = [
                $this->palmyra($tourist),
                $this->damascus($tourist),
                $this->medical($tourist),
                $this->coast($tourist),
                $this->educational($tourist),
            ];

            $this->calculateCosts($plans);
        });
    }

    private function palmyra(User $tourist): Plan
    {
        $plan = $this->plan($tourist, 'نهاية أسبوع في تدمر', 'tourism', today()->subWeeks(6)->next(Carbon::FRIDAY), 2, 2, null, 'باص نقل عام (بولمان)');
        $this->stay($plan, 'فندق واحة زنوبيا', 'غرفة مزدوجة اقتصادية', 1, 2);
        $this->place($plan, 1, 'مدينة تدمر الأثرية', '10:00', '13:30');
        $this->place($plan, 2, 'متحف تدمر', '10:00', '12:00');

        return $plan;
    }

    private function damascus(User $tourist): Plan
    {
        $plan = $this->plan($tourist, 'ثلاثة أيام في دمشق القديمة', 'tourism', today()->addWeeks(2)->next(Carbon::WEDNESDAY), 3, 2, 400, 'تكسي');
        $this->stay($plan, 'فندق قصر الياسمين', 'غرفة مزدوجة بإطلالة', 1, 3);
        $this->place($plan, 1, 'المتحف الوطني بدمشق', '10:00', '12:00');
        $this->place($plan, 1, 'التكية السليمانية', '12:15', '13:00');
        $this->service($plan, 1, 'مطعم ليوان الشام', 'غداء دمشقي تقليدي', '13:30', '15:00');
        $this->place($plan, 1, 'جبل قاسيون', '18:00', '19:30');
        $this->place($plan, 2, 'الجامع الأموي', '09:00', '10:30');
        $this->place($plan, 2, 'قصر العظم', '10:45', '12:00');
        $this->place($plan, 2, 'سوق الحميدية', '12:15', '13:45');
        $this->place($plan, 2, 'حي باب توما', '17:00', '19:00');
        $this->service($plan, 3, 'مطعم ليوان الشام', 'فطور شامي', '09:00', '10:00');
        $this->place($plan, 3, 'كنيسة حنانيا', '10:30', '11:30');
        $this->freeTime($plan, 3, '12:00', '14:00');

        return $plan;
    }

    private function medical(User $tourist): Plan
    {
        $anchor = $this->findService('مركز الحياة للفحوص الطبية', 'فحص متقدم');
        $plan = $this->plan($tourist, 'فحوص طبية في دمشق', 'medical', today()->addWeeks(3)->next(Carbon::SATURDAY), 4, 1, 450, 'تكسي', $anchor, treatmentDay: 2);
        $this->stay($plan, 'فندق قصر الياسمين', 'غرفة مفردة', 1, 4);
        $this->place($plan, 1, 'التكية السليمانية', '16:00', '17:00');
        $this->place($plan, 2, 'الجامع الأموي', '15:00', '16:30');
        $this->place($plan, 3, 'خان أسعد باشا', '10:30', '11:30');

        $day = $plan->dateOfDay(3);
        $plan->commitments()->create([
            'kind' => 'medical_appointment',
            'source' => 'manual',
            'title' => 'مراجعة نتائج الفحص مع الطبيب',
            'start_at' => $day->setTime(13, 0),
            'end_at' => $day->setTime(13, 45),
        ]);

        return $plan;
    }

    private function coast(User $tourist): Plan
    {
        $plan = $this->plan($tourist, 'عطلة عائلية على الساحل', 'tourism', today()->addWeeks(5)->next(Carbon::SUNDAY), 4, 4, 600, 'سيارة خاصة');
        $this->stay($plan, 'منتجع الموج الأزرق', 'شقة غرفتي نوم', 1, 4);
        $this->service($plan, 1, 'مطعم شباك الصياد', 'وجبة سمك طازج', '14:00', '15:30');
        $this->place($plan, 2, 'أوغاريت (رأس شمرا)', '10:00', '12:00');
        $this->place($plan, 2, 'شاطئ البسيط', '13:30', '17:00');
        $this->place($plan, 3, 'قلعة صلاح الدين', '10:00', '12:00');
        $this->place($plan, 3, 'كسب', '14:00', '16:30');
        $this->freeTime($plan, 4, '10:00', '12:00');

        return $plan;
    }

    /**
     * The week starts the day before the course does.
     */
    private function educational(User $tourist): Plan
    {
        $anchor = $this->findService('معهد الصنعة المهني', 'صناعة صابون الغار');
        $firstClass = $anchor->periods()->where('kind', 'commitment')->min('start_date');
        $plan = $this->plan($tourist, 'دورة صناعة صابون الغار في حلب', 'educational', Carbon::parse($firstClass)->subDay(), 7, 1, 600, 'تكسي', $anchor);
        $this->stay($plan, 'فندق دار الشهباء', 'غرفة مفردة حلبية', 1, 7);
        $this->place($plan, 1, 'قلعة حلب', '11:00', '13:00');
        $this->service($plan, 2, 'مطعم ليالي الشهباء', 'تشكيلة كبب حلبية', '13:00', '14:30');
        $this->place($plan, 3, 'المتحف الوطني بحلب', '13:30', '15:30');
        $this->place($plan, 4, 'الجامع الأموي الكبير بحلب', '13:00', '14:00');
        $this->place($plan, 5, 'سوق المدينة', '14:00', '16:00');
        $this->freeTime($plan, 7, '10:00', '13:00');

        return $plan;
    }

    private function plan(User $tourist, string $title, string $type, Carbon $start, int $days, int $travellers, ?float $budget, string $transport, ?Service $anchor = null, ?int $treatmentDay = null): Plan
    {
        $plan = $tourist->plans()->create([
            'title' => $title,
            'trip_type' => $type,
            'start_date' => $start,
            'duration_days' => $days,
            'travellers' => $travellers,
            'budget' => $budget,
            'transport_mode_id' => TransportMode::where('name', $transport)->value('id'),
            'anchor_service_id' => $anchor?->id,
            'treatment_day' => $treatmentDay,
        ]);

        app(PlanCommitments::class)->sync($plan);

        return $plan;
    }

    private function stay(Plan $plan, string $provider, string $name, int $day, int $endDay): void
    {
        $this->item($plan, 'stay', $day, '14:00', '11:00', ['service_id' => $this->findService($provider, $name)->id, 'end_day_no' => $endDay]);
    }

    private function service(Plan $plan, int $day, string $provider, string $name, string $start, string $end): void
    {
        $this->item($plan, 'service', $day, $start, $end, ['service_id' => $this->findService($provider, $name)->id]);
    }

    private function place(Plan $plan, int $day, string $name, string $start, string $end): void
    {
        $this->item($plan, 'place', $day, $start, $end, ['place_id' => PublicPlace::where('name', $name)->sole()->id]);
    }

    private function freeTime(Plan $plan, int $day, string $start, string $end): void
    {
        $this->item($plan, 'free_time', $day, $start, $end);
    }

    /**
     * @param  array<string, int>  $details
     */
    private function item(Plan $plan, string $type, int $day, string $start, string $end, array $details = []): void
    {
        $plan->items()->create(['item_type' => $type, 'day_no' => $day, 'sort_order' => 0, 'start_time' => $start, 'end_time' => $end, ...$details]);
    }

    private function findService(string $provider, string $name): Service
    {
        return Service::whereRelation('provider', 'business_name', $provider)->where('name', $name)->sole();
    }

    /**
     * Estimated distances, so that seeding needs no network; opening a plan later asks OSRM for the real ones.
     *
     * @param  list<Plan>  $plans
     */
    private function calculateCosts(array $plans): void
    {
        $wasUnavailable = Cache::has(DistanceService::UNAVAILABLE_KEY);
        Cache::put(DistanceService::UNAVAILABLE_KEY, true, DistanceService::FALLBACK_SECONDS);

        foreach ($plans as $plan) {
            $plan->resequenceItems();
            app(CostCalculator::class)->recalculate($plan->fresh());
        }

        if (! $wasUnavailable) {
            Cache::forget(DistanceService::UNAVAILABLE_KEY);
        }
    }
}
