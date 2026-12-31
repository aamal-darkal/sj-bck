<?php

namespace App\Models;

use App\Enums\ActivityLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Consecutive days of a medical service's treatment and the most activity the patient may do in them
 * (null = no activity at all). The phases follow each other from the day the treatment starts.
 */
#[Fillable(['service_id', 'sort_order', 'days', 'max_activity'])]
class TreatmentPhase extends Model
{
    public const MAX_PER_SERVICE = 10;

    /** Changing the treatment outdates the stored cost and warnings of the plans built on the service. */
    protected $touches = ['service'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_activity' => ActivityLevel::class,
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
