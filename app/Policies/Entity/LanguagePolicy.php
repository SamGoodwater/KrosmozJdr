<?php

namespace App\Policies\Entity;

use App\Models\Entity\Language;
use App\Models\User;

/**
 * Référentiel des langues — lecture publique ; création, édition et suppression admin+.
 */
class LanguagePolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Language $language): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function createAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Language $language): bool
    {
        return $user->isAdmin();
    }

    public function updateAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Language $language): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, Language $language): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, Language $language): bool
    {
        return $user->isAdmin();
    }
}
