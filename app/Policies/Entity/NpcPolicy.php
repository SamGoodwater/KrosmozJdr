<?php

declare(strict_types=1);

namespace App\Policies\Entity;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * PNJ : les MJ créent ; l’écriture suit `write_level`. Suppression et publication restent admin.
 */
class NpcPolicy extends BaseEntityPolicy
{
    /**
     * Un MJ peut créer un PNJ pour un scénario.
     */
    public function create(User $user): bool
    {
        return $user->isGameMaster();
    }

    /**
     * Même règle que la création unitaire.
     */
    public function createAny(User $user): bool
    {
        return $this->create($user);
    }

    /**
     * Admin, ou rôle au moins égal au `write_level` de la fiche.
     */
    public function update(User $user, Model $model): bool
    {
        return parent::update($user, $model);
    }

    /**
     * Édition multiple : MJ et au-dessus.
     */
    public function updateAny(User $user): bool
    {
        return $user->isGameMaster();
    }

    /**
     * Suppression unitaire : admin uniquement.
     */
    public function delete(User $user, Model $model): bool
    {
        return $user->isAdmin();
    }

    /**
     * Suppression multiple : admin uniquement.
     */
    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Maintenance : admin uniquement.
     */
    public function manageAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Publication `playable` : admin uniquement.
     */
    public function publish(User $user, ?Model $model = null): bool
    {
        return $user->isAdmin();
    }
}
