<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'price_per_km', 'capacity'])]
class TransportMode extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_per_km' => 'decimal:2',
            'capacity' => 'integer',
        ];
    }

    /**
     * How many vehicles of this mode carry the travellers: the price is per vehicle, and a started vehicle is paid in full.
     */
    public function vehiclesFor(int $travellers): int
    {
        return max(1, (int) ceil($travellers / max(1, $this->capacity)));
    }

    /**
     * Whether plans use this transport mode, so it must not be deleted.
     */
    public function isInUse(): bool
    {
        return DB::table('plans')->where('transport_mode_id', $this->id)->exists();
    }
}
