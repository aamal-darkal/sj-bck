<?php

namespace App\Models;

use Database\Factories\GroupTripFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['provider_id', 'title', 'program', 'start_date', 'end_date', 'price', 'capacity', 'status'])]
class GroupTrip extends Model
{
    /** @use HasFactory<GroupTripFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'price' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<ProviderProfile, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class, 'provider_id');
    }

    /**
     * @return HasMany<GroupTripRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(GroupTripRegistration::class, 'trip_id');
    }
}
