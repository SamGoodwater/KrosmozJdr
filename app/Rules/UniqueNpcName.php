<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Unicité du nom de créature parmi les PNJ, hors casse et espaces autour.
 *
 * Une fiche à la corbeille bloque encore le nom. Un doublon déjà en base
 * reste enregistrable tant que le nom de cette fiche ne change pas.
 *
 * @example (new UniqueNpcName($npcId))->validate('name', 'Ganymède', $fail)
 */
final class UniqueNpcName implements ValidationRule
{
    public function __construct(
        private readonly ?int $ignoreNpcId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $normalized = mb_strtolower(trim($value));

        // Un doublon déjà en base reste enregistrable tant que le nom ne change pas.
        if ($this->ignoreNpcId !== null) {
            $current = DB::table('npcs')
                ->join('creatures', 'creatures.id', '=', 'npcs.creature_id')
                ->where('npcs.id', $this->ignoreNpcId)
                ->value('creatures.name');
            if (is_string($current) && mb_strtolower(trim($current)) === $normalized) {
                return;
            }
        }

        $query = DB::table('npcs')
            ->join('creatures', 'creatures.id', '=', 'npcs.creature_id')
            ->whereRaw('LOWER(TRIM(creatures.name)) = ?', [$normalized]);

        if ($this->ignoreNpcId !== null) {
            $query->where('npcs.id', '!=', $this->ignoreNpcId);
        }

        if ($query->exists()) {
            $fail('Ce nom est déjà utilisé.');
        }
    }
}
