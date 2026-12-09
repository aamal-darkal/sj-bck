<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexAttentionBookingsRequest;
use App\Http\Resources\AdminBookingResource;
use App\Models\Booking;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Late, rejected and failed bookings for the admin to follow up, read-only: providers decide in their own systems.
 */
class BookingAttentionController extends Controller
{
    /**
     * Oldest first. "counts" follows the provider filter but not the kind, so each kind keeps its own total.
     */
    public function index(IndexAttentionBookingsRequest $request): AnonymousResourceCollection
    {
        $kind = $request->validated('kind');
        $providerId = $request->validated('provider_id');

        $bookings = Booking::query()
            ->when($kind, fn (Builder $query, string $value) => $query->ofAttentionKind($value), fn (Builder $query) => $query->needsAttention())
            ->when($providerId, fn (Builder $query, int $id) => $query->whereIn('service_id', Service::query()->select('id')->where('provider_id', $id)))
            ->with(['service.provider', 'user'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return AdminBookingResource::collection($bookings)->additional(['counts' => Booking::attentionCounts($providerId)]);
    }
}
