<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Refuse un second nom déjà pris, hors casse et espaces autour.
 *
 * Les fiches en corbeille bloquent encore le nom. Pas d’index SQL : des doublons
 * déjà en base feraient échouer une contrainte unique.
 *
 * @example (new UniqueEntityName('breeds'))->validate('name', 'Féca', $fail)
 */
final class UniqueEntityName implements ValidationRule
{
    public function __construct(
        private readonly string $table,
        private readonly ?int $ignoreId = null,
        private readonly string $column = 'name',
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! in_array($this->table, ['breeds', 'specializations', 'languages', 'campaigns', 'scenarios'], true)) {
            throw new \InvalidArgumentException('Table d’unicité non autorisée.');
        }
        if ($this->column !== 'name') {
            throw new \InvalidArgumentException('Colonne d’unicité non autorisée.');
        }
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $normalized = mb_strtolower(trim($value));

        // Un doublon déjà en base reste enregistrable tant que le nom ne change pas.
        if ($this->ignoreId !== null) {
            $current = DB::table($this->table)->where('id', $this->ignoreId)->value($this->column);
            if (is_string($current) && mb_strtolower(trim($current)) === $normalized) {
                return;
            }
        }

        $query = DB::table($this->table)
            ->whereRaw('LOWER(TRIM('.$this->column.')) = ?', [$normalized]);

        if ($this->ignoreId !== null) {
            $query->where('id', '!=', $this->ignoreId);
        }

        if ($query->exists()) {
            $fail('Ce nom est déjà utilisé.');
        }
    }
}
