<?php

namespace App\Http\Controllers\Ratings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ratings\RatingRequest;
use App\Http\Resources\OwnRatingResource;
use App\Http\Resources\RatingResource;
use App\Models\PublicPlace;
use App\Models\Rating;
use App\Services\RatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class PlaceRatingController extends Controller
{
    /**
     * Ratings of an active place, newest first.
     */
    public function index(PublicPlace $place): AnonymousResourceCollection
    {
        abort_unless($place->is_active, 404);

        return RatingResource::collection($place->ratings()->with('user')->latest('id')->paginate(20));
    }

    /**
     * The tourist's own rating, or null; still readable after the place is deactivated.
     */
    public function show(Request $request, PublicPlace $place): JsonResponse|OwnRatingResource
    {
        $rating = $this->ownRating($request, $place);

        return $rating ? OwnRatingResource::make($rating) : response()->json(['data' => null]);
    }

    public function update(RatingRequest $request, PublicPlace $place, RatingService $ratings): OwnRatingResource
    {
        abort_unless($place->is_active, 404);

        return OwnRatingResource::make($ratings->save($request->user(), $place, $request->validated()));
    }

    /**
     * Deleting works even after the place is deactivated.
     */
    public function destroy(Request $request, PublicPlace $place, RatingService $ratings): Response
    {
        $ratings->delete($this->ownRating($request, $place) ?? abort(404));

        return response()->noContent();
    }

    private function ownRating(Request $request, PublicPlace $place): ?Rating
    {
        return $place->ratings()->where('user_id', $request->user()->id)->first();
    }
}
