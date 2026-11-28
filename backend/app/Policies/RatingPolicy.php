<?php

namespace App\Policies;

use App\Models\Rating;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RatingPolicy
{
    /**
     * An admin never hides or restores the comment of a rating they wrote themselves.
     */
    public function moderate(User $admin, Rating $rating): Response
    {
        return $rating->user_id === $admin->id
            ? Response::deny('لا يمكنك مراجعة تعليق على تقييم كتبته بنفسك؛ يراجعه مدير آخر.')
            : Response::allow();
    }
}
