<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexBookingsRequest;
use App\Http\Resources\AdminBookingResource;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookingController extends Controller
{
    /**
     * Every booking, newest first, filtered by status and by the last N days; read-only.
     */
    public function index(IndexBookingsRequest $request): AnonymousResourceCollection
    {
        $bookings = Booking::query()
            ->when($request->validated('status'), fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($request->validated('days'), fn (Builder $query, int $days) => $query->where('created_at', '>=', now()->subDays($days)))
            ->with([
                'service.provider.user',
                'service.provider.contacts' => fn ($query) => $query->where('type', 'phone')->orderByDesc('is_primary')->orderBy('id'),
                'user',
            ])
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return AdminBookingResource::collection($bookings);
    }
}
