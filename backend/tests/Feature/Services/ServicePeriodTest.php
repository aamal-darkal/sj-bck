<?php

namespace Tests\Feature\Services;

use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\ServicePeriod;
use App\Models\ServiceTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ServicePeriodTest extends TestCase
{
    use RefreshDatabase;

    private ProviderProfile $provider;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = ProviderProfile::factory()->create();
        $this->service = Service::factory()
            ->for(ServiceTemplate::factory()->for($this->provider->mainCategory), 'template')
            ->for($this->provider, 'provider')
            ->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function period(array $overrides = []): array
    {
        return [
            'kind' => 'commitment',
            'day_of_week' => 1,
            'start_date' => null,
            'end_date' => null,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'note' => 'موعد متاح',
            ...$overrides,
        ];
    }

    private function store(array $overrides = []): TestResponse
    {
        return $this->actingAs($this->provider->user)
            ->postJson(route('provider.services.periods.store', $this->service), $this->period($overrides));
    }

    public function test_provider_adds_weekly_and_dated_periods_and_sees_them_on_the_service(): void
    {
        $this->store()->assertCreated()->assertJsonPath('data.start_time', '09:00');
        $this->store(['kind' => 'free', 'day_of_week' => 6, 'start_date' => '2027-09-19', 'end_date' => '2028-06-15', 'start_time' => '00:00', 'end_time' => '23:59'])
            ->assertCreated()
            ->assertJsonPath('data.end_date', '2028-06-15');

        $this->actingAs($this->provider->user)->getJson(route('provider.services.show', $this->service))
            ->assertOk()
            ->assertJsonCount(2, 'data.periods')
            ->assertJsonPath('data.periods.0.kind', 'commitment');
    }

    public function test_period_needs_a_weekday_or_a_date_range_and_valid_times(): void
    {
        $this->store(['day_of_week' => null])->assertUnprocessable()->assertJsonValidationErrors('day_of_week');
        $this->store(['day_of_week' => 7])->assertUnprocessable()->assertJsonValidationErrors('day_of_week');
        $this->store(['start_date' => '2027-01-10'])->assertUnprocessable()->assertJsonValidationErrors('end_date');
        $this->store(['start_date' => '2027-01-10', 'end_date' => '2027-01-09'])->assertUnprocessable()->assertJsonValidationErrors('end_date');
        $this->store(['start_time' => '11:00', 'end_time' => '09:00'])->assertUnprocessable()->assertJsonValidationErrors('end_time');
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: array<string, mixed>, 2: bool}>
     */
    public static function overlapCases(): array
    {
        $weekly = ['day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '11:00'];
        $january = ['day_of_week' => null, 'start_date' => '2027-01-01', 'end_date' => '2027-01-31', 'start_time' => '09:00', 'end_time' => '11:00'];

        return [
            'same weekday, overlapping times' => [$weekly, ['day_of_week' => 1, 'start_time' => '10:00', 'end_time' => '12:00'], true],
            'same weekday, back-to-back times' => [$weekly, ['day_of_week' => 1, 'start_time' => '11:00', 'end_time' => '12:00'], false],
            'another weekday' => [$weekly, ['day_of_week' => 2, 'start_time' => '09:00', 'end_time' => '11:00'], false],
            'overlapping date ranges' => [$january, [...$january, 'start_date' => '2027-01-20', 'end_date' => '2027-02-10'], true],
            'separate date ranges' => [$january, [...$january, 'start_date' => '2027-02-01', 'end_date' => '2027-02-10'], false],
            'date range containing the weekday' => [$weekly, [...$january, 'start_time' => '10:00'], true],
            'two-day range without the weekday' => [$weekly, [...$january, 'start_date' => '2027-01-01', 'end_date' => '2027-01-02'], false],
            'same weekday in separate date ranges' => [
                [...$weekly, 'start_date' => '2027-01-01', 'end_date' => '2027-01-31'],
                [...$weekly, 'start_date' => '2027-03-01', 'end_date' => '2027-03-31'],
                false,
            ],
        ];
    }

    #[DataProvider('overlapCases')]
    public function test_periods_of_the_same_kind_may_not_overlap(array $existing, array $new, bool $overlaps): void
    {
        ServicePeriod::factory()->for($this->service)->create($this->period($existing));

        $response = $this->store($new);

        $overlaps
            ? $response->assertUnprocessable()->assertJsonValidationErrors(['start_time' => 'تتداخل هذه الفترة مع فترة أخرى من النوع نفسه لهذه الخدمة.'])
            : $response->assertCreated();
    }

    public function test_periods_of_different_kinds_may_overlap(): void
    {
        ServicePeriod::factory()->for($this->service)->create($this->period());

        $this->store(['kind' => 'free'])->assertCreated();
    }

    public function test_a_period_does_not_overlap_with_itself_when_edited(): void
    {
        $period = ServicePeriod::factory()->for($this->service)->create($this->period());
        ServicePeriod::factory()->for($this->service)->create($this->period(['start_time' => '12:00', 'end_time' => '13:00']));

        $this->actingAs($this->provider->user)
            ->putJson(route('provider.periods.update', $period), $this->period(['end_time' => '11:30']))
            ->assertOk()
            ->assertJsonPath('data.end_time', '11:30');

        $this->actingAs($this->provider->user)
            ->putJson(route('provider.periods.update', $period), $this->period(['end_time' => '12:30']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('start_time');
    }

    public function test_provider_deletes_a_period(): void
    {
        $period = ServicePeriod::factory()->for($this->service)->create($this->period());

        $this->actingAs($this->provider->user)->deleteJson(route('provider.periods.destroy', $period))->assertNoContent();

        $this->assertModelMissing($period);
    }

    public function test_providers_cannot_manage_periods_of_others_services(): void
    {
        $other = Service::factory()->create();
        $period = ServicePeriod::factory()->for($other)->create();

        $this->actingAs($this->provider->user)
            ->postJson(route('provider.services.periods.store', $other), $this->period())
            ->assertNotFound();
        $this->actingAs($this->provider->user)->putJson(route('provider.periods.update', $period), $this->period())->assertNotFound();
        $this->actingAs($this->provider->user)->deleteJson(route('provider.periods.destroy', $period))->assertNotFound();

        $this->assertModelExists($period);
    }
}
