<?php

declare(strict_types=1);

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Booléen nullable : NULL reste NULL (héritage / « pas de valeur »).
 *
 * Le cast natif `boolean` de Laravel convertit NULL en `false` à la lecture,
 * ce qui casse les colonnes où NULL signifie « hériter du palier précédent ».
 *
 * @implements CastsAttributes<bool|null, bool|int|string|null>
 *
 * @example $casts = ['ritual_available' => NullableBoolean::class];
 */
final class NullableBoolean implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?bool
    {
        if ($value === null) {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, int|null>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null || $value === '') {
            return [$key => null];
        }

        return [$key => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0];
    }
}
