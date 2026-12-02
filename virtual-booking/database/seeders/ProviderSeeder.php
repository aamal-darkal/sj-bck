<?php

namespace Database\Seeders;

use App\Models\Provider;
use Illuminate\Database\Seeder;

class ProviderSeeder extends Seeder
{
    /**
     * The hosted providers, keyed by the slug the platform's integrations use in their base URL.
     *
     * @return array<string, array{name: string, accent_color: string, initials: string}>
     */
    public static function providers(): array
    {
        return [
            'beit-alward' => ['name' => 'فندق بيت الورد الدمشقي', 'accent_color' => '#8a2c3b', 'initials' => 'بو'],
            'dar-alshahba' => ['name' => 'فندق دار الشهباء', 'accent_color' => '#1d4e89', 'initials' => 'دش'],
            'shifa-hospital' => ['name' => 'مشفى الشفاء الحديث', 'accent_color' => '#0b6b57', 'initials' => 'شف'],
            'sham-smile' => ['name' => 'عيادة ابتسامة الشام', 'accent_color' => '#00697a', 'initials' => 'اب'],
            'ishraqa-clinic' => ['name' => 'مركز إشراقة للتجميل', 'accent_color' => '#8a3f78', 'initials' => 'إش'],
            'aldad-institute' => ['name' => 'معهد الضاد لتعليم العربية', 'accent_color' => '#5b3f9a', 'initials' => 'ضا'],
            'duroub-cars' => ['name' => 'شركة دروب لتأجير السيارات', 'accent_color' => '#a14a12', 'initials' => 'در'],
            'khuta-sham' => ['name' => 'مكتب خطى الشام للسياحة', 'accent_color' => '#3b5f1f', 'initials' => 'خش'],
        ];
    }

    /**
     * Create or update every provider. The token and the password are always reset to their base values
     * (the .env overrides, or the documented defaults), so running the seeder again restores them.
     */
    public function run(): void
    {
        foreach (self::providers() as $slug => $details) {
            Provider::updateOrCreate(['slug' => $slug], [
                'name' => $details['name'],
                'image' => "images/providers/{$slug}.svg",
                'accent_color' => $details['accent_color'],
                'token_hash' => Provider::hashToken(config("providers.tokens.{$slug}", "vbp-demo-{$slug}")),
                'password' => config('providers.password'),
            ]);
        }
    }
}
