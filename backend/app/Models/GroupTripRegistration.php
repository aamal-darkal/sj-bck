<?php

namespace App\Models;

use Database\Factories\GroupTripRegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['trip_id', 'user_id', 'persons', 'status'])]
class GroupTripRegistration extends Model
{
    /** @use HasFactory<GroupTripRegistrationFactory> */
    use HasFactory;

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
