<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateInterestsRequest;
use App\Http\Resources\InterestAnswerResource;
use App\Models\Interest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class InterestAnswerController extends Controller
{
    /**
     * The active interests with the tourist's answer: true, false, or null when unanswered.
     */
    public function show(Request $request): AnonymousResourceCollection
    {
        return $this->answers($request->user());
    }

    /**
     * Replace the tourist's answers to the active interests; answers to deactivated interests are kept.
     */
    public function update(UpdateInterestsRequest $request): AnonymousResourceCollection
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $user): void {
            $user->interests()->detach(Interest::where('is_active', true)->pluck('id')->all());

            $user->interests()->attach(
                collect($request->validated('answers'))
                    ->mapWithKeys(fn (array $item): array => [$item['interest_id'] => ['answer' => $item['answer']]])
                    ->all(),
            );
        });

        return $this->answers($user);
    }

    private function answers(User $user): AnonymousResourceCollection
    {
        $saved = $user->interests()->pluck('user_interests.answer', 'interests.id');

        return InterestAnswerResource::collection(
            Interest::where('is_active', true)->orderBy('id')->get()
                ->each(fn (Interest $interest) => $interest->setAttribute('answer', $saved->has($interest->id) ? (bool) $saved[$interest->id] : null)),
        );
    }
}
