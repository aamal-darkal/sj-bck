<?php

namespace Database\Seeders;

use App\Models\Interest;
use App\Models\User;
use Database\Seeders\Concerns\RefusesProduction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TouristSeeder extends Seeder
{
    use RefusesProduction;

    /**
     * Interests answered with yes by the fixed test tourist.
     */
    private const TEST_TOURIST_INTERESTS = ['history', 'archaeology', 'castles', 'food', 'photography'];

    /**
     * Get the demo tourists as e-mail => name.
     *
     * @return array<string, string>
     */
    public static function accounts(): array
    {
        $names = require database_path('seeders/data/names.php');
        $accounts = ['tourist@smartjourney.test' => 'سائح تجريبي'];

        foreach ($names['first'] as $index => [$firstName, $firstSlug]) {
            [$lastName, $lastSlug] = $names['last'][$index];
            $accounts["{$firstSlug}.{$lastSlug}@smartjourney.test"] = "{$firstName} {$lastName}";
        }

        return $accounts;
    }

    /**
     * Get the seeded demo tourists in a stable order.
     *
     * @return Collection<int, User>
     */
    public static function tourists(): Collection
    {
        return User::whereIn('email', array_keys(self::accounts()))->orderBy('id')->get();
    }

    /**
     * Add missing demo tourists with their interest answers and phone.
     */
    public function run(): void
    {
        $this->refuseProduction();

        $interests = require database_path('seeders/data/interests.php');
        $interestIds = Interest::pluck('id', 'short_name');
        $phoneNumber = 500;

        foreach (self::accounts() as $email => $name) {
            $phoneNumber++;

            if (User::where('email', $email)->exists()) {
                continue;
            }

            DB::transaction(function () use ($email, $name, $interests, $interestIds, $phoneNumber): void {
                $tourist = User::factory()->tourist()->create(['name' => $name, 'email' => $email]);

                foreach ($interests as $code => $interest) {
                    $answer = $email === 'tourist@smartjourney.test'
                        ? in_array($code, self::TEST_TOURIST_INTERESTS, true)
                        : crc32($email.$code) % 5 < 3;

                    $tourist->interests()->attach($interestIds[$interest['short_name']], ['answer' => $answer]);
                }

                $tourist->contacts()->create([
                    'type' => 'phone',
                    'value' => sprintf('+963900%06d', $phoneNumber),
                    'is_primary' => true,
                ]);
            });
        }
    }
}
