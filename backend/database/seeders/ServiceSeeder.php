<?php

namespace Database\Seeders;

use App\Models\Interest;
use App\Models\ServiceTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceSeeder extends Seeder
{
    /**
     * Add missing demo services with their field values and interests, without touching existing values.
     * A service whose template needs a location gets its provider's one when it has none.
     */
    public function run(): void
    {
        $interests = require database_path('seeders/data/interests.php');
        $templateData = require database_path('seeders/data/service_templates.php');
        $activityLevels = require database_path('seeders/data/service_activity_levels.php');
        $treatments = require database_path('seeders/data/service_treatments.php');
        $interestIds = Interest::pluck('id', 'short_name');
        $templates = ServiceTemplate::with('fields')->get()->keyBy('name');
        $providers = ProviderSeeder::profiles();

        foreach (require database_path('seeders/data/services.php') as $providerKey => $services) {
            foreach ($services as [$code, $templateCode, $name, $price, $pricingUnit, $minutes, $values, $interestCodes]) {
                $template = $templates[$templateData[$templateCode]['name']];
                $fieldKeys = array_keys($templateData[$templateCode]['fields']);

                $activityLevel = $activityLevels[$providerKey][$code] ?? null;
                $treatment = $treatments[$providerKey][$code] ?? [];

                DB::transaction(function () use ($providers, $providerKey, $template, $activityLevel, $treatment, $fieldKeys, $name, $price, $pricingUnit, $minutes, $values, $interestCodes, $interests, $interestIds): void {
                    $service = $providers[$providerKey]->services()->firstOrCreate(
                        ['name' => $name],
                        [
                            'template_id' => $template->id,
                            'price' => $price,
                            'pricing_unit' => $pricingUnit,
                            'estimated_duration_minutes' => $minutes,
                        ],
                    );

                    if ($template->requires_location && $service->latitude === null) {
                        $service->update([
                            'latitude' => $providers[$providerKey]->latitude,
                            'longitude' => $providers[$providerKey]->longitude,
                        ]);
                    }

                    if ($service->governorate_id === null) {
                        $service->update(['governorate_id' => $providers[$providerKey]->governorate_id]);
                    }

                    if ($service->activity_level === null && $activityLevel !== null) {
                        $service->update(['activity_level' => $activityLevel]);
                    }

                    if ($treatment !== [] && $service->treatmentPhases()->doesntExist()) {
                        $service->replaceTreatmentPhases(array_map(
                            fn (array $phase): array => ['days' => $phase[0], 'max_activity' => $phase[1]],
                            $treatment,
                        ));
                    }

                    if (! $service->wasRecentlyCreated) {
                        return;
                    }

                    $fields = $template->fields->keyBy('field_key');

                    foreach (array_combine($fieldKeys, $values) as $fieldKey => $value) {
                        if ($value === null) {
                            continue;
                        }

                        $service->fieldValues()->create([
                            'field_id' => $fields[$fieldKey]->id,
                            'value' => is_bool($value) ? (string) (int) $value : (string) $value,
                        ]);
                    }

                    $service->interests()->attach(array_map(
                        fn (string $code): int => $interestIds[$interests[$code]['short_name']],
                        $interestCodes,
                    ));
                });
            }
        }
    }
}
