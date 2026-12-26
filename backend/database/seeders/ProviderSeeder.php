<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Governorate;
use App\Models\Interest;
use App\Models\ProviderProfile;
use App\Models\User;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProviderSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Build the account e-mail of a provider key from data/providers.php.
     */
    public static function email(string $providerKey): string
    {
        return $providerKey.'@smartjourney.test';
    }

    /**
     * Get the demo provider profiles keyed by their data/providers.php key.
     *
     * @return array<string, ProviderProfile>
     */
    public static function profiles(): array
    {
        $providerKeys = array_keys(require database_path('seeders/data/providers.php'));

        $profilesByEmail = ProviderProfile::with('user')
            ->whereRelation('user', fn ($query) => $query->whereIn('email', array_map(self::email(...), $providerKeys)))
            ->get()
            ->keyBy('user.email');

        $profiles = [];

        foreach ($providerKeys as $providerKey) {
            $profiles[$providerKey] = $profilesByEmail[self::email($providerKey)];
        }

        return $profiles;
    }

    /**
     * Add missing demo providers with their account, sub categories, hours, contacts and interests.
     */
    public function run(): void
    {
        $this->refuseProduction();

        $categories = require database_path('seeders/data/categories.php');
        $interests = require database_path('seeders/data/interests.php');
        $profiles = require database_path('seeders/data/working_hours.php');
        $categoryModels = Category::with('subCategories')->get()->keyBy('name');
        $interestIds = Interest::pluck('id', 'short_name');
        $governorateIds = Governorate::pluck('id', 'name');
        $phoneNumber = 0;

        foreach (require database_path('seeders/data/providers.php') as $providerKey => $providerData) {
            $phoneNumber++;

            if (User::where('email', self::email($providerKey))->exists()) {
                ProviderProfile::whereRelation('user', 'email', self::email($providerKey))
                    ->whereNull('governorate_id')
                    ->update(['governorate_id' => $governorateIds[$providerData['governorate']]]);

                continue;
            }

            DB::transaction(function () use ($providerKey, $providerData, $categories, $interests, $profiles, $categoryModels, $interestIds, $governorateIds, $phoneNumber): void {
                $user = User::factory()->provider()->create([
                    'name' => $providerData['owner'],
                    'email' => self::email($providerKey),
                ]);

                $categoryData = $categories[$providerData['category']];
                $category = $categoryModels[$categoryData['name']];

                $provider = $user->providerProfile()->create([
                    'main_category_id' => $category->id,
                    'business_name' => $providerData['name'],
                    'description' => $providerData['description'],
                    'governorate_id' => $governorateIds[$providerData['governorate']],
                    'latitude' => $providerData['latitude'],
                    'longitude' => $providerData['longitude'],
                    'account_status' => $providerData['status'],
                    'review_note' => $providerData['review_note'] ?? null,
                ]);

                $subCategoryIds = $category->subCategories->pluck('id', 'name');

                $provider->subCategories()->attach(array_map(
                    fn (string $code): int => $subCategoryIds[$categoryData['sub_categories'][$code]],
                    $providerData['sub_categories'],
                ));

                $provider->interests()->attach(array_map(
                    fn (string $code): int => $interestIds[$interests[$code]['short_name']],
                    $providerData['interests'],
                ));

                $profile = $profiles[$providerData['hours']];

                foreach ($profile['days'] as $day) {
                    $provider->workingHours()->create([
                        'day_of_week' => $day,
                        'opens_at' => $profile['opens_at'],
                        'closes_at' => $profile['closes_at'],
                    ]);
                }

                $phone = sprintf('+963900%06d', $phoneNumber);

                $user->contacts()->createMany([
                    ['type' => 'phone', 'value' => $phone, 'is_primary' => true, 'is_public' => true],
                    ['type' => 'whatsapp', 'value' => $phone, 'is_public' => true],
                    ['type' => 'website', 'value' => 'https://example.com/'.$providerKey, 'is_public' => true],
                ]);
            });
        }
    }
}
