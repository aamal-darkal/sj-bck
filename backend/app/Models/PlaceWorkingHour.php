<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['place_id', 'day_of_week', 'opens_at', 'closes_at'])]
#[WithoutTimestamps]
class PlaceWorkingHour extends Model
{
    /**
     * @return BelongsTo<PublicPlace, $this>
     */
    public function place(): BelongsTo
    {
        return $this->belongsTo(PublicPlace::class, 'place_id');
    }
}
