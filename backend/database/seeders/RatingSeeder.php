<?php

namespace Database\Seeders;

use App\Models\PublicPlace;
use App\Models\Rating;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RatingSeeder extends Seeder
{
    private const PLACES_PER_TOURIST = 9;

    private const SERVICES_PER_TOURIST = 6;

    /**
     * Stars distribution used to pick a realistic rating.
     */
    private const STARS = [5, 5, 5, 5, 4, 4, 4, 3, 3, 2, 5, 4, 1];

    /**
     * Add ratings for demo tourists that have none, then refresh the denormalized averages.
     */
    public function run(): void
    {
        $texts = require database_path('seeders/data/demo_texts.php');
        $places = PublicPlace::orderBy('id')->get();
        $services = Service::where('is_visible', true)
            ->whereRelation('provider', 'account_status', 'approved')
            ->orderBy('id')
            ->get();

        foreach (TouristSeeder::tourists() as $tourist) {
            if ($tourist->ratings()->exists()) {
                continue;
            }

            DB::transaction(function () use ($tourist, $places, $services, $texts): void {
                foreach ($this->pick($places, $tourist, self::PLACES_PER_TOURIST) as $place) {
                    Rating::factory()->forPlace($place)->create($this->attributes($tourist, $place->name, $texts['place_comments']));
                }

                foreach ($this->pick($services, $tourist, self::SERVICES_PER_TOURIST) as $service) {
                    Rating::factory()->forService($service)->create($this->attributes($tourist, $service->name, $texts['service_comments']));
                }
            });
        }

        $this->refreshAverages();
    }

    /**
     * Pick distinct items in an order that is stable for the tourist.
     *
     * @template TModel of PublicPlace|Service
     *
     * @param  Collection<int, TModel>  $items
     * @return Collection<int, TModel>
     */
    private function pick(Collection $items, User $tourist, int $count): Collection
    {
        return $items->sortBy(fn (PublicPlace|Service $item): int => crc32($tourist->email.$item->id))->take($count);
    }

    /**
     * @param  array<int, array<int, string|null>>  $comments
     * @return array<string, mixed>
     */
    private function attributes(User $tourist, string $itemName, array $comments): array
    {
        $hash = crc32($itemName.$tourist->email);
        $stars = self::STARS[$hash % count(self::STARS)];
        $ratedAt = now()->subDays(1 + $hash % 90);

        return [
            'user_id' => $tourist->id,
            'stars' => $stars,
            'comment' => $comments[$stars][intdiv($hash, 100) % count($comments[$stars])],
            'created_at' => $ratedAt,
            'updated_at' => $ratedAt,
        ];
    }

    private function refreshAverages(): void
    {
        foreach ([PublicPlace::class, Service::class] as $model) {
            $model::withAvg('ratings', 'stars')->withCount('ratings')->get()->each(function (PublicPlace|Service $item): void {
                $item->newQuery()->whereKey($item->getKey())->update([
                    'avg_rating' => round((float) $item->ratings_avg_stars, 2),
                    'ratings_count' => $item->getAttribute('ratings_count'),
                ]);
            });
        }
    }
}
