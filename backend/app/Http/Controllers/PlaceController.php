<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexPlacesRequest;
use App\Http\Resources\PlaceResource;
use App\Models\PublicPlace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PlaceController extends Controller
{
    /**
     * Active places, filtered; with "near" they are limited to the radius and sorted by distance.
     */
    public function index(IndexPlacesRequest $request): AnonymousResourceCollection
    {
        $near = $request->nearPoint();

        $places = PublicPlace::query()
            ->where('is_active', true)
            ->with(['governorate', 'interests'])
            ->when($request->validated('governorate_id'), fn (Builder $query, int $id) => $query->where('governorate_id', $id))
            ->when($request->validated('interest_id'), fn (Builder $query, int $id) => $query->whereHas('interests', fn (Builder $query) => $query->whereKey($id)))
            ->when($request->validated('search'), fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query->whereLike('name', "%{$search}%")->orWhereLike('description', "%{$search}%")
            ))
            ->when($request->has('outdoor'), fn (Builder $query) => $query->where('is_outdoor', $request->boolean('outdoor')))
            ->when($request->boolean('free'), fn (Builder $query) => $query->where(fn (Builder $query) => $query->whereNull('entry_price')->orWhere('entry_price', 0)))
            ->when($near, fn (Builder $query) => $query->near($near[0], $near[1], (float) ($request->validated('radius_km') ?? 25)))
            ->when(! $near, fn (Builder $query) => $query->orderByDesc('avg_rating')->orderBy('name'))
            ->paginate(20)
            ->withQueryString();

        return PlaceResource::collection($places);
    }

    /**
     * An active place with its hours, interests and credited images.
     */
    public function show(PublicPlace $place): PlaceResource
    {
        abort_unless($place->is_active, 404);

        return PlaceResource::make($place->load([
            'governorate',
            'interests',
            'workingHours' => fn ($query) => $query->orderBy('day_of_week')->orderBy('opens_at'),
            'images',
        ]));
    }
}
