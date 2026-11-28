<?php

namespace App\Services;

use App\Models\PublicPlace;
use App\Models\Rating;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Saves and deletes ratings while keeping avg_rating and ratings_count of the place or service in step.
 * Each change locks the place or service row first, then recalculates from the ratings table.
 */
class RatingService
{
    /**
     * Create or update the user's rating. A concurrent first rating that wins the unique index
     * makes this one retry, in a new transaction, as an update.
     *
     * @param  array{stars: int, comment?: string|null}  $attributes
     */
    public function save(User $user, PublicPlace|Service $target, array $attributes): Rating
    {
        try {
            return $this->saveOnce($user, $target, $attributes);
        } catch (UniqueConstraintViolationException) {
            return $this->saveOnce($user, $target, $attributes);
        }
    }

    public function delete(Rating $rating): void
    {
        DB::transaction(function () use ($rating): void {
            $target = $this->lock($rating->place_id !== null ? PublicPlace::class : Service::class, $rating->place_id ?? $rating->service_id);

            $rating->delete();
            $this->refresh($target);
        });
    }

    /**
     * @param  array{stars: int, comment?: string|null}  $attributes
     */
    private function saveOnce(User $user, PublicPlace|Service $target, array $attributes): Rating
    {
        return DB::transaction(function () use ($user, $target, $attributes): Rating {
            $locked = $this->lock($target::class, $target->getKey());

            $rating = Rating::firstOrNew(['user_id' => $user->id, $this->column($locked) => $locked->getKey()]);
            $rating->fill(['stars' => $attributes['stars'], 'comment' => $attributes['comment'] ?? null])->save();

            $this->refresh($locked);

            return $rating;
        });
    }

    /**
     * @param  class-string<PublicPlace|Service>  $model
     */
    private function lock(string $model, int $id): PublicPlace|Service
    {
        return $model::query()->lockForUpdate()->findOrFail($id);
    }

    /**
     * Recalculate from the ratings table without touching updated_at, which plans use to detect price changes.
     */
    private function refresh(PublicPlace|Service $target): void
    {
        $totals = Rating::query()
            ->where($this->column($target), $target->getKey())
            ->toBase()
            ->selectRaw('count(*) as total, avg(stars) as average')
            ->first();

        DB::table($target->getTable())->where('id', $target->getKey())->update([
            'ratings_count' => (int) $totals->total,
            'avg_rating' => round((float) $totals->average, 2),
        ]);
    }

    private function column(PublicPlace|Service $target): string
    {
        return $target instanceof PublicPlace ? 'place_id' : 'service_id';
    }
}
