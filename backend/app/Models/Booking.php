<?php

namespace App\Models;

use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A booking request for a provider service, sent to the provider's own booking system.
 *
 * sending → pending → confirmed | rejected; cancel_requested → cancelled; "failed" means it could not be sent.
 */
#[Fillable([
    'user_id', 'service_id', 'plan_item_id', 'plan_id', 'group_trip_id', 'start_date', 'end_date', 'persons',
    'quoted_price', 'external_reference', 'idempotency_key', 'status', 'attempt_count', 'next_poll_at', 'last_error',
    'cancel_failed_at', 'answers',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /** Every status, in the order lists and counts show them. */
    public const STATUSES = ['sending', 'pending', 'confirmed', 'rejected', 'cancel_requested', 'cancelled', 'failed'];

    /** Statuses that hold the service at the provider (or are about to). */
    public const ACTIVE = ['sending', 'pending', 'confirmed', 'cancel_requested'];

    /** Statuses whose outcome is still waiting on the provider. */
    public const POLLED = ['pending', 'cancel_requested'];

    /** Statuses the provider's system may report. */
    public const PROVIDER_STATUSES = ['pending', 'confirmed', 'rejected', 'cancelled'];

    /** A pending or sending booking is late once it is older than this many hours. */
    public const LATE_AFTER_HOURS = 24;

    /** Statuses that become late when they wait too long. */
    public const LATE_STATUSES = ['sending', 'pending'];

    /** Statuses the admin always follows up, however old. */
    public const ALWAYS_FOLLOWED = ['rejected', 'failed'];

    /** Why a booking needs the admin's attention. */
    public const ATTENTION_KINDS = ['late', 'rejected', 'failed', 'cancel_failed'];

    /** A confirmed booking can be cancelled until this many days before it starts. */
    public const CANCEL_DAYS_BEFORE = 7;

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            $booking->idempotency_key ??= (string) Str::uuid();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'answers' => 'array',
            'quoted_price' => 'decimal:2',
            'next_poll_at' => 'datetime',
            'cancel_failed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsTo<PlanItem, $this>
     */
    public function planItem(): BelongsTo
    {
        return $this->belongsTo(PlanItem::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return BelongsTo<GroupTrip, $this>
     */
    public function groupTrip(): BelongsTo
    {
        return $this->belongsTo(GroupTrip::class);
    }

    /**
     * @return HasMany<BookingStatusHistory, $this>
     */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * Pending or sending for more than LATE_AFTER_HOURS since the booking was created.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeLate(Builder $query): void
    {
        $query->whereIn('status', self::LATE_STATUSES)
            ->where('created_at', '<', now()->subHours(self::LATE_AFTER_HOURS));
    }

    /**
     * Bookings of the services of one provider.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeOfProvider(Builder $query, int $providerId): void
    {
        $query->whereIn('service_id', Service::query()->select('id')->where('provider_id', $providerId));
    }

    /**
     * Late, rejected or failed bookings, and cancelled ones the provider still holds.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeNeedsAttention(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereIn('status', self::ALWAYS_FOLLOWED)
            ->orWhere(fn (Builder $query) => $query->late())
            ->orWhereNotNull('cancel_failed_at'));
    }

    /**
     * @param  Builder<Booking>  $query
     * @param  'late'|'rejected'|'failed'|'cancel_failed'  $kind
     */
    public function scopeOfAttentionKind(Builder $query, string $kind): void
    {
        match ($kind) {
            'late' => $query->late(),
            'cancel_failed' => $query->whereNotNull('cancel_failed_at'),
            default => $query->where('status', $kind),
        };
    }

    /**
     * Why the admin should follow this booking, or null when there is no reason.
     *
     * @return 'late'|'rejected'|'failed'|'cancel_failed'|null
     */
    public function attentionKind(): ?string
    {
        return match (true) {
            $this->cancel_failed_at !== null => 'cancel_failed',
            in_array($this->status, self::ALWAYS_FOLLOWED, true) => $this->status,
            in_array($this->status, self::LATE_STATUSES, true) && $this->created_at->lt(now()->subHours(self::LATE_AFTER_HOURS)) => 'late',
            default => null,
        };
    }

    /**
     * Number of bookings of the query per status; every status is present, in STATUSES order.
     *
     * @param  Builder<Booking>  $query
     * @return array<string, int>
     */
    public static function countsByStatus(Builder $query): array
    {
        $totals = $query->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->get()
            ->pluck('total', 'status');

        return collect(self::STATUSES)->mapWithKeys(fn (string $status): array => [$status => (int) ($totals->get($status) ?? 0)])->all();
    }

    /**
     * Bookings created on each UTC day from N days ago until today, oldest first; days without bookings count zero.
     *
     * @param  Builder<Booking>  $query
     * @return array<int, array{date: string, count: int}>
     */
    public static function countsByDay(Builder $query, int $days): array
    {
        $totals = $query->toBase()
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->get()
            ->pluck('total', 'day');

        return collect(range($days, 0))
            ->map(fn (int $ago): string => now()->subDays($ago)->toDateString())
            ->map(fn (string $date): array => ['date' => $date, 'count' => (int) ($totals->get($date) ?? 0)])
            ->all();
    }

    /**
     * How many bookings need the admin's attention, per reason, optionally for one provider.
     *
     * @return array{late: int, rejected: int, failed: int, cancel_failed: int}
     */
    public static function attentionCounts(?int $providerId = null): array
    {
        $rows = static::query()
            ->when($providerId, fn (Builder $query, int $id) => $query->ofProvider($id))
            ->toBase()
            ->whereIn('status', [...self::LATE_STATUSES, ...self::ALWAYS_FOLLOWED])
            ->selectRaw('status, count(*) as total, sum(case when created_at < ? then 1 else 0 end) as aged', [now()->subHours(self::LATE_AFTER_HOURS)])
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        return [
            'late' => (int) ($rows->get('sending')?->aged ?? 0) + (int) ($rows->get('pending')?->aged ?? 0),
            'rejected' => (int) ($rows->get('rejected')?->total ?? 0),
            'failed' => (int) ($rows->get('failed')?->total ?? 0),
            'cancel_failed' => static::query()
                ->when($providerId, fn (Builder $query, int $id) => $query->ofProvider($id))
                ->whereNotNull('cancel_failed_at')
                ->count(),
        ];
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE, true);
    }

    /**
     * Why the tourist cannot cancel now, or null when they can: unconfirmed bookings at any time,
     * confirmed ones until seven days before the start.
     */
    public function cancellationProblem(): ?string
    {
        $problem = match (true) {
            in_array($this->status, ['sending', 'pending'], true) => null,
            $this->status === 'confirmed' && today()->addDays(self::CANCEL_DAYS_BEFORE)->lte($this->start_date) => null,
            $this->status === 'confirmed' => 'لا يمكن إلغاء حجز مؤكد قبل أقل من '.self::CANCEL_DAYS_BEFORE.' أيام من بدايته.',
            $this->status === 'cancel_requested' => 'طلب الإلغاء قيد المعالجة لدى المزوّد.',
            default => 'لا يمكن إلغاء هذا الحجز.',
        };

        if ($problem === null && ! $this->providerAcceptsCancellation()) {
            return 'لا يقبل المزوّد الإلغاء عبر المنصة. تواصل معه مباشرة لإلغاء الحجز.';
        }

        return $problem;
    }

    /**
     * Whether the provider entered a cancel path, so the platform can ask it to cancel.
     */
    public function providerAcceptsCancellation(): bool
    {
        $this->loadMissing('service.provider.integration');

        return filled($this->service->provider->integration?->cancel_path);
    }

    /** Stored in last_error when status checks stop for a booking whose dates have passed. */
    public const POLLING_STOPPED_NOTE = 'Status checks stopped: the booking end date passed without a final status from the provider.';

    /**
     * Whether the booking's last day is over.
     */
    public function hasEnded(): bool
    {
        return $this->end_date->lt(today());
    }

    /**
     * Every 5 minutes during the booking's first hour, then hourly.
     */
    public function nextPollAt(): Carbon
    {
        return $this->created_at->gt(now()->subHour()) ? now()->addMinutes(5) : now()->addHour();
    }

    /**
     * @param  'platform'|'provider_poll'|'tourist'  $source
     * @param  array<string, mixed>|null  $rawResponse
     */
    public function recordStatus(string $status, string $source, ?array $rawResponse = null): void
    {
        $from = $this->status;
        $this->status = $status;
        $this->save();

        $this->statusHistory()->create([
            'from_status' => $from,
            'to_status' => $status,
            'source' => $source,
            'raw_response' => $rawResponse,
            'created_at' => now(),
        ]);
    }
}
