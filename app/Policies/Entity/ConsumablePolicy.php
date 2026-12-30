<?php

namespace App\Policies\Entity;

use App\Models\Entity\Consumable;
use App\Policies\Entity\Concerns\LibraryCreatable;

/**
 * Policy d'autorisation pour l'entité Consumable.
 *
 * Utilise BaseEntityPolicy pour les méthodes communes.
 */
class ConsumablePolicy extends BaseEntityPolicy
{
    use LibraryCreatable;
}
