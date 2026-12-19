<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Identifiant de la fiche en cours, pour ignorer son propre nom à la mise à jour.
 *
 * @example $this->routeModelId('breed')
 */
trait ResolvesRouteModelId
{
    protected function routeModelId(string $parameter): ?int
    {
        $value = $this->route($parameter);
        if ($value instanceof Model) {
            return (int) $value->getKey();
        }

        return is_numeric($value) ? (int) $value : null;
    }
}
