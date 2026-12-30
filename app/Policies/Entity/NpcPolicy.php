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

    public function delete(User $user, Model $model): bool
    {
        if ($this->library()->supports($model) && $this->library()->isPrivate($model)) {
            return $this->library()->userCanDeletePrivate($user, $model);
        }

        return $user->isAdmin();
    }

    /**
     * Édition multiple : MJ et au-dessus.
     */
    public function updateAny(User $user): bool
    {
        return $user->isGameMaster();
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
        if ($model !== null && $this->library()->supports($model) && $this->library()->isPrivate($model)) {
            return $this->update($user, $model);
        }

        return $user->isAdmin();
    }
}
