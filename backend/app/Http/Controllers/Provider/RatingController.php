<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\IndexRatingsRequest;
use App\Http\Resources\RatingResource;
use App\Http\Resources\ServiceRatingSummaryResource;
use App\Models\Rating;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Ratings of the provider's own services, read-only.
 */
class RatingController extends Controller
{
    /**
     * Newest first, optionally for one of the provider's services; another provider's service is not found.
     */
    public function index(IndexRatingsRequest $request): AnonymousResourceCollection
    {
        $providerId = $request->user()->providerProfile->id;
        $serviceId = $request->validated('service_id');

        abort_if($serviceId && ! Service::whereKey($serviceId)->where('provider_id', $providerId)->exists(), 404);

        $ratings = Rating::query()
            ->whereHas('service', fn (Builder $service) => $service->where('provider_id', $providerId))
            ->when($serviceId, fn (Builder $query, int $id) => $query->where('service_id', $id))
            ->with(['user', 'service'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return RatingResource::collection($ratings);
    }

    /**
     * Average, count and stars distribution of each of the provider's services.
     */
    public function summary(Request $request): AnonymousResourceCollection
    {
        $providerId = $request->user()->providerProfile->id;

        $distribution = Rating::query()
            ->join('services', 'services.id', '=', 'ratings.service_id')
            ->where('services.provider_id', $providerId)
            ->groupBy('ratings.service_id', 'ratings.stars')
            ->toBase()
            ->selectRaw('ratings.service_id, ratings.stars, count(*) as total')
            ->get()
            ->groupBy('service_id');

        $services = Service::where('provider_id', $providerId)->orderBy('name')->get()->each(function (Service $service) use ($distribution): void {
            $service->setAttribute('stars_distribution', array_map(fn (int $stars): array => [
                'stars' => $stars,
                'count' => (int) ($distribution->get($service->id)?->firstWhere('stars', $stars)?->total ?? 0),
            ], range(1, 5)));
        });

        return ServiceRatingSummaryResource::collection($services);
    }
}
