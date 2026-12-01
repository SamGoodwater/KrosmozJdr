<?php

declare(strict_types=1);

namespace App\Policies\Entity;

use App\Policies\Entity\Concerns\AdminMutationsOnly;

/**
 * Classes : lecture via {@see BaseEntityPolicy} (matrice + read/write_level).
 * Mutations via {@see AdminMutationsOnly} (admin only).
 */
class BreedPolicy extends BaseEntityPolicy
{
    use AdminMutationsOnly;
}
