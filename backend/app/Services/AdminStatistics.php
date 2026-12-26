<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\GroupTrip;
use App\Models\GroupTripRegistration;
use App\Models\Plan;
use App\Models\ProviderProfile;
use App\Models\PublicPlace;
use App\Models\Rating;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The numbers on the admin dashboard. Everything is a current total except the bookings of the last N days;
 * each figure is a grouped count, so the cost does not grow with the amount of data per row.
 */
class AdminStatistics
{
    /**
     * @return array<string, mixed>
     */
    public function forDays(int $days): array
    {
        $roles = User::query()->toBase()->selectRaw('role, count(*) as total')->groupBy('role')->get()->pluck('total', 'role');
        $accounts = ProviderProfile::query()->toBase()->selectRaw('account_status, count(*) as total')->groupBy('account_status')->get()->pluck('total', 'account_status');
        $visibility = Service::query()->toBase()->selectRaw('is_visible, count(*) as total')->groupBy('is_visible')->get()->pluck('total', 'is_visible');
        $places = PublicPlace::query()->toBase()->selectRaw('is_active, count(*) as total')->groupBy('is_active')->get()->pluck('total', 'is_active');
        $plans = Plan::query()->toBase()->selectRaw('trip_type, count(*) as total')->groupBy('trip_type')->get()->pluck('total', 'trip_type');
        $recent = Booking::query()->where('created_at', '>=', now()->subDays($days));

        return [
            'days' => $days,
            'users' => [
                'tourists' => (int) ($roles->get('tourist') ?? 0),
                'providers' => (int) ($roles->get('provider') ?? 0),
                'admins' => (int) ($roles->get('admin') ?? 0),
                'blocked' => User::query()->where('status', 'blocked')->count(),
            ],
            'providers' => [
                'pending' => (int) ($accounts->get('pending') ?? 0),
                'approved' => (int) ($accounts->get('approved') ?? 0),
                'rejected' => (int) ($accounts->get('rejected') ?? 0),
            ],
            'services' => [
                'visible' => (int) ($visibility->get(1) ?? 0),
                'hidden' => (int) ($visibility->get(0) ?? 0),
            ],
            'places' => [
                'active' => (int) ($places->get(1) ?? 0),
                'inactive' => (int) ($places->get(0) ?? 0),
            ],
            'plans' => [
                'tourism' => (int) ($plans->get('tourism') ?? 0),
                'medical' => (int) ($plans->get('medical') ?? 0),
                'educational' => (int) ($plans->get('educational') ?? 0),
            ],
            'bookings' => [
                'by_status' => Booking::countsByStatus(Booking::query()),
                'recent' => [
                    'total' => (clone $recent)->count(),
                    'by_status' => Booking::countsByStatus(clone $recent),
                    'by_day' => Booking::countsByDay($recent, $days),
                ],
                'attention' => Booking::attentionCounts(),
            ],
            'complaints' => [
                'open' => Complaint::query()->where('status', 'open')->count(),
            ],
            'ratings' => [
                'hidden_comments' => Rating::query()->whereNotNull('hidden_at')->count(),
            ],
            'group_trips' => [
                'open' => GroupTrip::query()->whereCurrentStatus('open')->count(),
                'full' => GroupTrip::query()->whereCurrentStatus('full')->count(),
                'closed' => GroupTrip::query()->whereCurrentStatus('closed')->count(),
                'cancelled' => GroupTrip::query()->whereNotNull('cancelled_at')->count(),
                'registered_persons' => (int) GroupTripRegistration::query()
                    ->where('status', 'registered')
                    ->whereHas('trip', fn (Builder $trip) => $trip->whereNull('cancelled_at'))
                    ->sum('persons'),
            ],
        ];
    }
}
