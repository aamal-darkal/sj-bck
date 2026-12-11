<?php

namespace Tests\Feature;

use App\Models\Provider;
use Database\Seeders\ProviderSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProviderSeederTest extends TestCase
{
    use RefreshDatabase;

    /** The codes the platform's seeded integrations point at (backend ProviderIntegrationSeeder). */
    private const PLATFORM_SLUGS = [
        'beit-alward', 'dar-alshahba', 'shifa-hospital', 'sham-smile',
        'ishraqa-clinic', 'aldad-institute', 'duroub-cars', 'khuta-sham',
    ];

    public function test_the_seeder_creates_at_least_six_providers_with_the_platform_slugs(): void
    {
        $this->seed(ProviderSeeder::class);

        $this->assertGreaterThanOrEqual(6, Provider::count());
        $this->assertEqualsCanonicalizing(self::PLATFORM_SLUGS, Provider::pluck('slug')->all());
    }

    public function test_every_provider_has_its_name_image_and_a_readable_accent_color(): void
    {
        $this->seed(ProviderSeeder::class);

        foreach (Provider::all() as $provider) {
            $this->assertNotSame('', $provider->name);
            $this->assertSame("images/providers/{$provider->slug}.svg", $provider->image);
            $this->assertFileExists(public_path($provider->image));
            $this->assertGreaterThanOrEqual(4.5, $this->contrastWithWhite($provider->accent_color), $provider->slug);
        }
    }

    public function test_tokens_are_stored_as_hashes_of_the_known_demo_values(): void
    {
        $this->seed(ProviderSeeder::class);

        foreach (self::PLATFORM_SLUGS as $slug) {
            $provider = Provider::where('slug', $slug)->firstOrFail();

            $this->assertSame(Provider::hashToken("vbp-demo-{$slug}"), $provider->token_hash);
            $this->assertStringNotContainsString("vbp-demo-{$slug}", $provider->token_hash);
        }
    }

    public function test_all_providers_share_the_demo_password_stored_hashed(): void
    {
        $this->seed(ProviderSeeder::class);

        foreach (Provider::all() as $provider) {
            $this->assertNotSame('password', $provider->password);
            $this->assertTrue(Hash::check('password', $provider->password));
        }
    }

    public function test_seeding_again_resets_changed_tokens_passwords_and_looks(): void
    {
        $this->seed(ProviderSeeder::class);

        $provider = Provider::where('slug', 'beit-alward')->firstOrFail();
        $provider->update(['name' => 'Other', 'accent_color' => '#000000', 'token_hash' => Provider::hashToken('changed'), 'password' => 'changed']);

        $this->seed(ProviderSeeder::class);

        $provider->refresh();
        $this->assertSame(count(self::PLATFORM_SLUGS), Provider::count());
        $this->assertSame('فندق بيت الورد الدمشقي', $provider->name);
        $this->assertSame('#8a2c3b', $provider->accent_color);
        $this->assertSame(Provider::hashToken('vbp-demo-beit-alward'), $provider->token_hash);
        $this->assertTrue(Hash::check('password', $provider->password));
    }

    public function test_seeding_in_production_warns_that_the_demo_values_are_public(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--class' => ProviderSeeder::class, '--force' => true])
            ->expectsOutputToContain('public demo values')
            ->assertSuccessful();

        $this->assertSame(count(self::PLATFORM_SLUGS), Provider::count());
    }

    private function contrastWithWhite(string $hex): float
    {
        [$red, $green, $blue] = array_map(function (string $channel): float {
            $value = hexdec($channel) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));

        return 1.05 / (0.2126 * $red + 0.7152 * $green + 0.0722 * $blue + 0.05);
    }
}
