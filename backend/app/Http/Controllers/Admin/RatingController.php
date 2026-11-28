<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexAdminRatingsRequest;
use App\Http\Resources\AdminRatingResource;
use App\Models\Rating;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * Moderation of rating comments. Hiding removes only the comment from what others see; the stars still count.
 */
class RatingController extends Controller
{
    /**
     * Ratings with a comment, newest first, optionally only hidden or only visible ones.
     */
    public function index(IndexAdminRatingsRequest $request): AnonymousResourceCollection
    {
        $ratings = Rating::query()
            ->whereNotNull('comment')
            ->when($request->has('hidden'), fn (Builder $query) => $request->boolean('hidden')
                ? $query->whereNotNull('hidden_at')
                : $query->whereNull('hidden_at'))
            ->with(['user', 'place', 'service.provider', 'hiddenBy'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return AdminRatingResource::collection($ratings);
    }

    public function hide(Request $request, Rating $rating): AdminRatingResource
    {
        Gate::authorize('moderate', $rating);

        abort_if($rating->comment === null, 409, 'لا يوجد تعليق لإخفائه.');

        if (! $rating->isHidden()) {
            $rating->forceFill(['hidden_at' => now(), 'hidden_by' => $request->user()->id])->save();
        }

        return $this->present($rating);
    }

    public function restore(Rating $rating): AdminRatingResource
    {
        Gate::authorize('moderate', $rating);

        $rating->forceFill(['hidden_at' => null, 'hidden_by' => null])->save();

        return $this->present($rating);
    }

    private function present(Rating $rating): AdminRatingResource
    {
        return AdminRatingResource::make($rating->load(['user', 'place', 'service.provider', 'hiddenBy']));
    }
}
