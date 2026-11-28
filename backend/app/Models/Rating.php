<?php

namespace App\Models;

use Database\Factories\RatingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['user_id', 'place_id', 'service_id', 'stars', 'comment'])]
class Rating extends Model
{
    /** @use HasFactory<RatingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stars' => 'integer',
            'hidden_at' => 'datetime',
        ];
    }

    /**
     * A rating is about exactly one place or one service.
     */
    protected static function booted(): void
    {
        static::saving(function (Rating $rating): void {
            if (($rating->place_id === null) === ($rating->service_id === null)) {
                throw new LogicException('A rating must have exactly one of place_id and service_id.');
            }
        });
    }

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<PublicPlace, $this>
     */
    public function place(): BelongsTo
    {
        return $this->belongsTo(PublicPlace::class, 'place_id');
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function hiddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by');
    }
}
