<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexAdminPlacesRequest;
use App\Http\Requests\Admin\PlaceRequest;
use App\Http\Resources\PlaceResource;
use App\Models\PublicPlace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PlaceController extends Controller
{
    /**
     * All places, active and inactive, filtered by governorate, status and name.
     */
    public function index(IndexAdminPlacesRequest $request): AnonymousResourceCollection
    {
        $places = PublicPlace::query()
            ->with('governorate')
            ->when($request->validated('governorate_id'), fn (Builder $query, int $id) => $query->where('governorate_id', $id))
            ->when($request->has('is_active'), fn (Builder $query) => $query->where('is_active', $request->boolean('is_active')))
            ->when($request->validated('search'), fn (Builder $query, string $search) => $query->whereLike('name', "%{$search}%"))
            ->orderBy('governorate_id')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return PlaceResource::collection($places);
    }

    public function show(PublicPlace $place): PlaceResource
    {
        return PlaceResource::make(self::loadDetails($place));
    }

    public function store(PlaceRequest $request): JsonResponse
    {
        $place = DB::transaction(fn (): PublicPlace => $this->save(new PublicPlace, $request));

        return PlaceResource::make(self::loadDetails($place))->response()->setStatusCode(201);
    }

    public function update(PlaceRequest $request, PublicPlace $place): PlaceResource
    {
        DB::transaction(fn (): PublicPlace => $this->save($place, $request));

        return PlaceResource::make(self::loadDetails($place->fresh()));
    }

    /**
     * Delete a place that no rating or plan refers to; otherwise it can only be deactivated.
     */
    public function destroy(PublicPlace $place): Response
    {
        abort_if($place->isInUse(), 409, 'لا يمكن حذف المكان لأن له تقييمات أو يظهر في خطط رحلات. يمكنك إلغاء تفعيله بدلاً من ذلك.');

        $paths = $place->images()->pluck('path')->all();

        DB::transaction(function () use ($place): void {
            $place->delete();
        });

        Storage::disk('uploads')->delete($paths);

        return response()->noContent();
    }

    private function save(PublicPlace $place, PlaceRequest $request): PublicPlace
    {
        $place->fill($request->safe()->except(['hours', 'interest_ids']))->save();
        $place->interests()->sync($request->validated('interest_ids', []));
        $place->workingHours()->delete();

        if (! $place->is_always_open) {
            $place->workingHours()->createMany($request->validated('hours'));
        }

        return $place;
    }

    public static function loadDetails(PublicPlace $place): PublicPlace
    {
        return $place->load([
            'governorate',
            'interests',
            'workingHours' => fn ($query) => $query->orderBy('day_of_week')->orderBy('opens_at'),
            'images',
        ]);
    }
}
