<?php

namespace App\Models;

use Database\Factories\ComplaintFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id', 'provider_id', 'service_id', 'reason_id', 'text', 'status', 'handled_by', 'admin_note',
])]
class Complaint extends Model
{
    /** @use HasFactory<ComplaintFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<ProviderProfile, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class, 'provider_id');
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * A complaint is about one service, or about the provider as a whole when it names none.
     */
    public function type(): string
    {
        return $this->service_id === null ? 'provider' : 'service';
    }

    /** What the complaint is about, as notifications word it. */
    public function subjectLabel(): string
    {
        return $this->service_id === null
            ? "المزوّد «{$this->provider->business_name}»"
            : "الخدمة «{$this->service->name}»";
    }

    /**
     * @return BelongsTo<ComplaintReason, $this>
     */
    public function reason(): BelongsTo
    {
        return $this->belongsTo(ComplaintReason::class, 'reason_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
