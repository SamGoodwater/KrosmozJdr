<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Résout une route par id numérique ou par slug.
 *
 * Les liens de fiche passent tantôt l’id, tantôt le slug.
 */
trait ResolvesNumericIdOrSlug
{
    /**
     * @param  mixed  $value
     * @param  string|null  $field
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $key = $field ?? $this->getRouteKeyName();
        $found = null;

        if ($key === $this->getKeyName() && ctype_digit((string) $value)) {
            $found = $this->newQuery()->whereKey($value)->first();
        }

        if ($found === null) {
            $found = $this->newQuery()->where('slug', (string) $value)->first();
        }

        if ($found === null && $key !== $this->getKeyName() && $key !== 'slug') {
            $found = $this->newQuery()->where($key, $value)->first();
        }

        if ($found === null) {
            throw (new ModelNotFoundException)->setModel(static::class, [$value]);
        }

        return $found;
    }
}
