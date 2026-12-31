<?php

namespace Tests\Feature;

use App\Models\Service;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ServiceSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_only_use_templates_of_their_provider(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (Service::with(['provider.subCategories', 'template'])->get() as $service) {
            $this->assertSame($service->provider->main_category_id, $service->template->category_id, $service->name);

            if ($service->template->sub_category_id !== null) {
                $this->assertContains($service->template->sub_category_id, $service->provider->subCategories->modelKeys(), $service->name);
            }
        }
    }

    public function test_services_that_need_a_location_stand_at_their_provider_and_the_providers_show_on_the_map(): void
    {
        $this->seed(DatabaseSeeder::class);
        $needLocation = fn () => Service::whereRelation('template', 'requires_location', true);

        $this->assertGreaterThan(50, $needLocation()->count());

        foreach ($needLocation()->with('provider')->get() as $service) {
            $this->assertSame($service->provider->latitude, $service->latitude, $service->name);
            $this->assertSame($service->provider->longitude, $service->longitude, $service->name);
        }

        $this->getJson(route('map.points', ['type' => 'services']))->assertOk()->assertJsonPath('meta.truncated', false)->assertJsonPath('data.0.type', 'provider');
    }

    public function test_seeding_again_fills_a_missing_location_and_keeps_a_chosen_one(): void
    {
        $this->seed(DatabaseSeeder::class);
        [$missing, $moved] = Service::whereRelation('template', 'requires_location', true)->orderBy('id')->take(2)->get();
        $missing->update(['latitude' => null, 'longitude' => null]);
        $moved->update(['latitude' => 34.5, 'longitude' => 36.5]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($missing->provider->latitude, $missing->refresh()->latitude);
        $this->assertSame('34.5000000', $moved->refresh()->latitude);
    }

    public function test_field_values_respect_required_flags_and_data_types(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (Service::with(['template.fields', 'fieldValues'])->get() as $service) {
            $values = $service->fieldValues->pluck('value', 'field_id');
            $this->assertEmpty($values->keys()->diff($service->template->fields->modelKeys()), $service->name);

            foreach ($service->template->fields as $field) {
                $value = $values[$field->id] ?? null;
                $label = $service->name.' / '.$field->field_key;

                if ($value === null) {
                    $this->assertFalse($field->is_required, $label);

                    continue;
                }

                $this->assertTrue(match ($field->data_type) {
                    'select' => in_array($value, $field->options, true),
                    'number' => is_numeric($value),
                    'boolean' => in_array($value, ['0', '1'], true),
                    'date' => Carbon::canBeCreatedFromFormat($value, 'Y-m-d'),
                    'time' => Carbon::canBeCreatedFromFormat($value, 'H:i'),
                    'url' => filter_var($value, FILTER_VALIDATE_URL) !== false,
                    default => $value !== '',
                }, $label);
            }
        }
    }

    public function test_medical_services_and_study_programs_expose_fixed_commitments(): void
    {
        $this->seed(DatabaseSeeder::class);

        $services = Service::whereHas('template.category.tripTypes', fn ($query) => $query->where('is_anchor', true))
            ->whereRelation('template', 'name', '!=', 'سكن طلابي');

        $this->assertGreaterThan(0, $services->count());
        $this->assertSame(0, (clone $services)->whereDoesntHave('periods', fn ($query) => $query->where('kind', 'commitment'))->count());
        $this->assertSame(0, (clone $services)->whereRelation('template.fields', 'field_key', 'end_date')
            ->whereDoesntHave('periods', fn ($query) => $query->where('kind', 'free'))->count());
    }

    public function test_appointment_slots_are_inside_the_provider_working_hours(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (Service::with(['periods', 'provider.workingHours'])->has('periods')->get() as $service) {
            foreach ($service->periods->where('kind', 'commitment') as $period) {
                $hours = $service->provider->workingHours->firstWhere('day_of_week', $period->day_of_week);

                $this->assertNotNull($hours, $service->name);
                $this->assertGreaterThanOrEqual(substr($hours->opens_at, 0, 5), substr($period->start_time, 0, 5), $service->name);
                $this->assertLessThanOrEqual(substr($hours->closes_at, 0, 5), substr($period->end_time, 0, 5), $service->name);
            }
        }
    }

    public function test_medical_services_alone_describe_their_treatment(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (Service::with(['template.category.tripTypes', 'treatmentPhases'])->get() as $service) {
            $this->assertSame($service->template->requiresTreatment(), $service->treatmentPhases->isNotEmpty(), $service->name);
        }
    }

    public function test_seeding_again_fills_a_missing_treatment_and_keeps_a_chosen_one(): void
    {
        $this->seed(DatabaseSeeder::class);
        [$missing, $chosen] = Service::has('treatmentPhases', '>', 1)->orderBy('id')->take(2)->get();
        $expected = $missing->treatmentPhases()->pluck('days')->all();
        $missing->treatmentPhases()->delete();
        $chosen->replaceTreatmentPhases([['days' => 9, 'max_activity' => 'calm']]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($expected, $missing->treatmentPhases()->pluck('days')->all());
        $this->assertSame([9], $chosen->treatmentPhases()->pluck('days')->all());
    }
}
