<?php

declare(strict_types=1);

namespace App\Policies\Entity;

use App\Policies\Entity\Concerns\AdminMutationsOnly;
use App\Policies\Entity\Concerns\LibraryCreatable;

/**
 * États / conditions : visibilité via {@see BaseEntityPolicy} ; mutations admin only.
 */
class ConditionPolicy extends BaseEntityPolicy
{
    use AdminMutationsOnly;
    use LibraryCreatable;
}
