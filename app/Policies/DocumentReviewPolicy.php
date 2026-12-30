<?php

namespace App\Policies;

use App\Models\DocumentReview;
use App\Models\User;

class DocumentReviewPolicy
{
    /** Nobody approves their own text, except an administrator, who may publish without a review anyway. */
    public function decide(User $user, DocumentReview $review): bool
    {
        return $user->isAdministrator()
            || ($user->isReviewer() && $review->user_id !== $user->id && $review->document?->user_id !== $user->id);
    }
}
