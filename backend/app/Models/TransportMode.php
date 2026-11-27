<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'price_per_km'])]
class TransportMode extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_per_km' => 'decimal:2',
        ];
    }

    /**
     * Whether plans use this transport mode, so it must not be deleted.
     */
    public function isInUse(): bool
    {
        return DB::table('plans')->where('transport_mode_id', $this->id)->exists();
    }
}
