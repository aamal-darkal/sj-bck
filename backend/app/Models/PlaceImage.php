<?php

namespace App\Models;

use Database\Factories\PlaceImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['place_id', 'path', 'author', 'license', 'license_url', 'source_url', 'sort_order'])]
class PlaceImage extends Model
{
    /** @use HasFactory<PlaceImageFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<PublicPlace, $this>
     */
    public function place(): BelongsTo
    {
        return $this->belongsTo(PublicPlace::class, 'place_id');
    }
}
