<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ServicePeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A weekly slot (day_of_week: 0 = Saturday … 6 = Friday) or a date range, possibly both (weekly within a range),
 * with a daily time window. "commitment" periods are appointments or classes; "free" periods are breaks.
 */
#[Fillable(['service_id', 'kind', 'day_of_week', 'start_date', 'end_date', 'start_time', 'end_time', 'note'])]
class ServicePeriod extends Model
{
    /** @use HasFactory<ServicePeriodFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return array{day_of_week: ?int, start_date: ?string, end_date: ?string, start_time: string, end_time: string}
     */
    public function schedule(): array
    {
        return [
            'day_of_week' => $this->day_of_week,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
        ];
    }

    /**
     * Whether two schedules share a moment: their times overlap and they fall on at least one common day.
     *
     * @param  array{day_of_week: ?int, start_date: ?string, end_date: ?string, start_time: string, end_time: string}  $a
     * @param  array{day_of_week: ?int, start_date: ?string, end_date: ?string, start_time: string, end_time: string}  $b
     */
    public static function schedulesOverlap(array $a, array $b): bool
    {
        $time = fn (string $value): string => substr($value, 0, 5);

        if (! ($time($a['start_time']) < $time($b['end_time']) && $time($b['start_time']) < $time($a['end_time']))) {
            return false;
        }

        $from = max($a['start_date'] ?? '0001-01-01', $b['start_date'] ?? '0001-01-01');
        $to = min($a['end_date'] ?? '9999-12-31', $b['end_date'] ?? '9999-12-31');

        if ($from > $to) {
            return false;
        }

        if ($a['day_of_week'] !== null && $b['day_of_week'] !== null) {
            return $a['day_of_week'] === $b['day_of_week'];
        }

        $weekday = $a['day_of_week'] ?? $b['day_of_week'];

        return $weekday === null || self::rangeContainsWeekday($from, $to, $weekday);
    }

    private static function rangeContainsWeekday(string $from, string $to, int $weekday): bool
    {
        $day = CarbonImmutable::parse($from);
        $last = CarbonImmutable::parse($to);

        for ($checked = 0; $checked < 7 && $day->lte($last); $checked++, $day = $day->addDay()) {
            if (($day->dayOfWeek + 1) % 7 === $weekday) {
                return true;
            }
        }

        return false;
    }
}
