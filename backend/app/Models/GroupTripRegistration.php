<?php

namespace App\Models;

use Database\Factories\GroupTripRegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['trip_id', 'user_id', 'persons', 'price_per_person', 'status'])]
class GroupTripRegistration extends Model
{
    /** @use HasFactory<GroupTripRegistrationFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['price_per_person' => 'decimal:2'];
    }

    public function totalPrice(): string
    {
        return number_format($this->persons * (float) $this->price_per_person, 2, '.', '');
    }

    /**
     * @return BelongsTo<GroupTrip, $this>
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(GroupTrip::class, 'trip_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
