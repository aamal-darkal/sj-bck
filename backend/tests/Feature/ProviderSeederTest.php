<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ProviderIntegration;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\ServiceBookingConfig;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProviderSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_category_has_a_template_and_two_approved_providers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, Category::doesntHave('serviceTemplates')->count());
        $this->assertSame(0, Category::whereHas('providers', fn ($query) => $query->where('account_status', 'approved'), '<', 2)->count());
    }

    public function test_pending_and_rejected_providers_have_no_services(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, ProviderProfile::where('account_status', 'pending')->count());
        $this->assertNotNull(ProviderProfile::where('account_status', 'rejected')->sole()->review_note);
        $this->assertSame(0, ProviderProfile::where('account_status', '!=', 'approved')->has('services')->count());
    }

    public function test_integration_tokens_are_stored_encrypted(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(8, ProviderIntegration::count());
        $this->assertSame(0, DB::table('provider_integrations')->where('auth_token', 'like', 'vbp-demo-%')->count());
        $this->assertStringStartsWith('vbp-demo-', ProviderIntegration::firstOrFail()->auth_token);
    }

    public function test_integrations_get_default_http_methods(): void
    {
        $provider = ProviderProfile::factory()->create();

        $integration = ProviderIntegration::create([
            'provider_id' => $provider->id,
            'base_url' => 'https://example.com',
            'status_path' => '/bookings/{reference}',
            'auth_token' => 'secret',
        ])->refresh();

        $this->assertSame('GET', $integration->status_method);
        $this->assertSame('POST', $integration->cancel_method);
    }

    public function test_seeded_integrations_use_the_documented_http_methods(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(8, ProviderIntegration::where('status_method', 'GET')->where('cancel_method', 'POST')->count());
    }

    public function test_service_codes_are_unique_per_provider_and_keep_the_documented_paths(): void
    {
        foreach (require database_path('seeders/data/services.php') as $providerKey => $services) {
            $codes = array_column($services, 0);

            $this->assertContainsOnlyInt($codes, $providerKey);
            $this->assertSame($codes, array_values(array_unique($codes)), $providerKey);
        }

        $this->seed(DatabaseSeeder::class);

        $paths = [
            'غرفة مزدوجة تراثية' => '/services/1/bookings',
            'زرعة سن Straumann' => '/services/3/bookings',
            'دورة عربية صيفية مكثفة' => '/services/4/bookings',
            'باقة تدمر' => '/services/2/bookings',
        ];

        foreach ($paths as $serviceName => $path) {
            $this->assertSame($path, Service::where('name', $serviceName)->sole()->bookingConfig->create_path);
        }
    }

    public function test_demo_services_ask_for_valid_booking_fields_by_their_template(): void
    {
        $this->seed(DatabaseSeeder::class);

        $room = Service::where('name', 'غرفة مزدوجة تراثية')->sole()->bookingConfig;
        $this->assertSame(['bed_preference', 'special_requests'], array_column($room->booking_fields, 'key'));

        foreach (ServiceBookingConfig::all() as $config) {
            $keys = array_column($config->booking_fields, 'key');

            $this->assertSame($keys, array_values(array_unique($keys)));
            $this->assertSame([], array_intersect($keys, ServiceBookingConfig::reservedFieldKeys()));
            $this->assertLessThanOrEqual(ServiceBookingConfig::MAX_BOOKING_FIELDS, count($keys));

            foreach ($config->booking_fields as $field) {
                $this->assertContains($field['type'], ServiceBookingConfig::BOOKING_FIELD_TYPES);
                $this->assertSame($field['type'] === 'select', isset($field['options']));
            }
        }
    }
}
