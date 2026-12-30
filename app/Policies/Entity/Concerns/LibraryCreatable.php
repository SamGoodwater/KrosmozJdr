<?php

declare(strict_types=1);

namespace App\Policies\Entity\Concerns;

use App\Models\User;

/**
 * Création ouverte aux MJ pour les types du grimoire.
 */
trait LibraryCreatable
{
    public function create(User $user): bool
    {
        return $user->isGameMaster();
    }

    public function createAny(User $user): bool
    {
        return $this->create($user);
    }
}
