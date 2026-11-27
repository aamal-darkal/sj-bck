<?php

namespace App\Models;

use Database\Factories\ComplaintReasonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['label'])]
#[WithoutTimestamps]
class ComplaintReason extends Model
{
    /** @use HasFactory<ComplaintReasonFactory> */
    use HasFactory;

    /**
     * @return HasMany<Complaint, $this>
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'reason_id');
    }

    /**
     * Whether complaints use this reason, so it must not be deleted.
     */
    public function isInUse(): bool
    {
        return $this->complaints()->exists();
    }
}
