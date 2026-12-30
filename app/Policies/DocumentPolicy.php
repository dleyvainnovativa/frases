<?php

namespace App\Policies;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Document $document): bool
    {
        return $this->owns($user, $document)
            || $user->isAdministrator()
            || ($user->isReviewer() && $document->status === DocumentStatus::InReview);
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Archived documents and documents in review are read-only. */
    public function update(User $user, Document $document): bool
    {
        return $this->manage($user, $document) && ! $document->isArchived() && ! $document->isInReview();
    }

    /** Everyone else needs a reviewer's approval. */
    public function publishDirectly(User $user, Document $document): bool
    {
        return $user->isAdministrator();
    }

    /** Archive, reactivate and duplicate. */
    public function manage(User $user, Document $document): bool
    {
        return $this->owns($user, $document) || $user->isAdministrator();
    }

    public function delete(User $user, Document $document): bool
    {
        return $this->owns($user, $document) || $user->isAdministrator();
    }

    public function restore(User $user, Document $document): bool
    {
        return $this->owns($user, $document) || $user->isAdministrator();
    }

    public function forceDelete(User $user, Document $document): bool
    {
        return $user->isAdministrator();
    }

    private function owns(User $user, Document $document): bool
    {
        return $document->user_id === $user->id;
    }
}
