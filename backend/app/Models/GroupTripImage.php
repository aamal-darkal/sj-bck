<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['trip_id', 'path', 'author', 'license', 'license_url', 'source_url', 'sort_order'])]
class GroupTripImage extends Model
{
    /**
     * @return BelongsTo<GroupTrip, $this>
     */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(GroupTrip::class, 'trip_id');
    }
}
