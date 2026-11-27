<?php

namespace Tests\Feature\ProviderProfile;

use App\Models\ProviderProfile;
use App\Models\ServiceTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationBoundsTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_location_must_be_inside_syria(): void
    {
        $profile = ProviderProfile::factory()->create();
        $payload = ['business_name' => 'فندق', 'description' => 'وصف', 'sub_category_ids' => [], 'interest_ids' => []];

        $this->actingAs($profile->user)
            ->putJson(route('provider.profile.update'), [...$payload, 'latitude' => 38.1, 'longitude' => 33.5112])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'latitude' => 'يجب أن يكون الموقع داخل سوريا: خط العرض بين 32 و37.5.',
                'longitude' => 'يجب أن يكون الموقع داخل سوريا: خط الطول بين 35.5 و42.5.',
            ]);

        $this->actingAs($profile->user)
            ->putJson(route('provider.profile.update'), [...$payload, 'latitude' => 32.0, 'longitude' => 42.5])
            ->assertOk();
    }

    public function test_service_location_must_be_inside_syria(): void
    {
        $profile = ProviderProfile::factory()->create();
        $template = ServiceTemplate::factory()->for($profile->mainCategory)->create(['requires_location' => true]);

        $this->actingAs($profile->user)
            ->postJson(route('provider.services.store'), [
                'template_id' => $template->id,
                'name' => 'غرفة',
                'price' => 50,
                'pricing_unit' => 'per_night',
                'latitude' => 40.0,
                'longitude' => 36.3,
                'values' => [],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('latitude')
            ->assertJsonMissingValidationErrors('longitude');
    }
}
