<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * A road distance between two places/services, stored once per pair in canonical order (road distance is treated as symmetric).
 */
#[Table('distance_cache')]
#[Fillable(['from_type', 'from_id', 'to_type', 'to_id', 'distance_km', 'duration_minutes', 'source'])]
class DistanceCache extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'distance_km' => 'float',
            'duration_minutes' => 'float',
        ];
    }
}
