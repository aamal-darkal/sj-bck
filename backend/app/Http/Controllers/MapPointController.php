<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexMapPointsRequest;
use App\Http\Resources\MapPointResource;
use App\Models\PublicPlace;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;

/**
 * Light list of located places and services for the map, limited to the visible area.
 * "near" and "bounds" both apply when sent together (a point must satisfy both); with "near" the closest come first.
 */
class MapPointController extends Controller
{
    public function index(IndexMapPointsRequest $request): AnonymousResourceCollection
    {
        $limit = IndexMapPointsRequest::LIMIT;
        $near = $request->nearPoint();

        $points = collect()
            ->when($request->includesPlaces(), fn (Collection $points) => $points->concat($this->places($request, $near)->limit($limit + 1)->get()))
            ->when($request->includesServices(), fn (Collection $points) => $points->concat($this->services($request, $near)->limit($limit + 1)->get()));

        $points = $near
            ? $points->sortBy('distance_sq')
            : $points->sortBy([['avg_rating', 'desc'], ['id', 'asc']]);

        return MapPointResource::collection($points->values()->take($limit))
            ->additional(['meta' => ['truncated' => $points->count() > $limit, 'limit' => $limit]]);
    }

    /**
     * @param  array{0: float, 1: float}|null  $near
     * @return Builder<PublicPlace>
     */
    private function places(IndexMapPointsRequest $request, ?array $near): Builder
    {
        return PublicPlace::query()
            ->where('is_active', true)
            ->with('interests')
            ->when($request->validated('governorate_id'), fn (Builder $query, int $id) => $query->where('governorate_id', $id))
            ->when($request->validated('interest_id'), fn (Builder $query, int $id) => $query->whereHas('interests', fn (Builder $query) => $query->whereKey($id)))
            ->when($request->validated('search'), fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query->whereLike('name', "%{$search}%")->orWhereLike('description', "%{$search}%")
            ))
            ->when($request->has('outdoor'), fn (Builder $query) => $query->where('is_outdoor', $request->boolean('outdoor')))
            ->when($request->boolean('free'), fn (Builder $query) => $query->where(fn (Builder $query) => $query->whereNull('entry_price')->orWhere('entry_price', 0)))
            ->when($near, fn (Builder $query) => $query->near($near[0], $near[1], $request->radiusKm()))
            ->when($request->bounds(), fn (Builder $query, array $bounds) => $this->withinBounds($query, 'public_places', $bounds))
            ->when(! $near, fn (Builder $query) => $query->orderByDesc('public_places.avg_rating')->orderBy('public_places.id'));
    }

    /**
     * @param  array{0: float, 1: float}|null  $near
     * @return Builder<Service>
     */
    private function services(IndexMapPointsRequest $request, ?array $near): Builder
    {
        return Service::query()
            ->publiclyVisible()
            ->whereNotNull('services.latitude')
            ->whereNotNull('services.longitude')
            ->with(['template', 'provider'])
            ->when($request->validated('category_id'), fn (Builder $query, int $id) => $query->whereHas('template', fn (Builder $template) => $template->where('category_id', $id)))
            ->when($request->validated('sub_category_id'), fn (Builder $query, int $id) => $query->whereHas('template', fn (Builder $template) => $template->where('sub_category_id', $id)))
            ->when($request->validated('interest_id'), fn (Builder $query, int $id) => $query->whereHas('interests', fn (Builder $query) => $query->whereKey($id)))
            ->when($request->boolean('bookable'), fn (Builder $query) => $query->bookable())
            ->when($request->validated('search'), fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query->whereLike('services.name', "%{$search}%")
                    ->orWhereHas('provider', fn (Builder $provider) => $provider->whereLike('business_name', "%{$search}%"))
            ))
            ->when($near, fn (Builder $query) => $query->near($near[0], $near[1], $request->radiusKm()))
            ->when($request->bounds(), fn (Builder $query, array $bounds) => $this->withinBounds($query, 'services', $bounds))
            ->when(! $near, fn (Builder $query) => $query->orderByDesc('services.avg_rating')->orderBy('services.id'));
    }

    /**
     * @param  Builder<*>  $query
     * @param  array{0: float, 1: float, 2: float, 3: float}  $bounds
     * @return Builder<*>
     */
    private function withinBounds(Builder $query, string $table, array $bounds): Builder
    {
        [$south, $west, $north, $east] = $bounds;

        return $query->whereBetween("{$table}.latitude", [$south, $north])->whereBetween("{$table}.longitude", [$west, $east]);
    }
}
