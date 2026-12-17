<?php

declare(strict_types=1);

namespace App\Models\Pivots;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Pivot npc_spell : variante de sort choisie pour un emplacement de classe.
 *
 * @property int $npc_id
 * @property int $spell_id
 * @property int $character_level
 * @property int $slot_index
 * @property int $id
 *
 * @example
 * $npc->spells()->sync([12 => ['character_level' => 1, 'slot_index' => 2]]);
 */
class NpcSpellPivot extends Pivot
{
    /** @var bool */
    public $incrementing = true;

    protected $table = 'npc_spell';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'npc_id',
        'spell_id',
        'character_level',
        'slot_index',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'character_level' => 'integer',
            'slot_index' => 'integer',
        ];
    }
}
