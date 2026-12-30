<?php

namespace App\Policies\Entity;

use App\Models\Entity\Item;
use App\Policies\Entity\Concerns\LibraryCreatable;

/**
 * Policy d'autorisation pour l'entité Item.
 *
 * Utilise BaseEntityPolicy pour les méthodes communes.
 */
class ItemPolicy extends BaseEntityPolicy
{
    use LibraryCreatable;
}
