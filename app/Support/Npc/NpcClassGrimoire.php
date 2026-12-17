<?php

declare(strict_types=1);

namespace App\Support\Npc;

use App\Models\Entity\Npc;
use App\Models\Entity\Spell;
use App\Models\Pivots\BreedSpellPivot;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Grimoire PNJ = variantes choisies sur la grille breed_spell de la classe.
 *
 * Une ligne npc_spell = un emplacement (character_level, slot_index) → un spell_id.
 * Pas de creature_spell (kit monstre).
 *
 * @example
 * $rows = NpcClassGrimoire::resolveFromSpellIds($npc, [12, 34]);
 * NpcClassGrimoire::sync($npc, $rows);
 */
final class NpcClassGrimoire
{
    /**
     * @param  list<int>  $spellIds
     * @return list<array{spell_id: int, character_level: int, slot_index: int}>
     */
    public static function resolveFromSpellIds(Npc $npc, array $spellIds): array
    {
        $breedId = $npc->breed_id;
        if ($breedId === null) {
            if ($spellIds !== []) {
                throw ValidationException::withMessages([
                    'spells' => 'Ce PNJ n’a pas de classe : impossible d’attacher des sorts de grimoire.',
                ]);
            }

            return [];
        }

        $ids = array_values(array_unique(array_map('intval', $spellIds)));
        $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return [];
        }

        /** @var list<array{spell_id: int, character_level: int, slot_index: int}> $attachments */
        $attachments = [];
        $usedSlots = [];

        foreach ($ids as $spellId) {
            $candidates = BreedSpellPivot::query()
                ->where('breed_id', $breedId)
                ->where('spell_id', $spellId)
                ->orderBy('character_level')
                ->orderBy('slot_index')
                ->orderBy('choice_order')
                ->get(['character_level', 'slot_index', 'spell_id']);

            if ($candidates->isEmpty()) {
                $name = Spell::query()->whereKey($spellId)->value('name') ?? "#{$spellId}";
                throw ValidationException::withMessages([
                    'spells' => "« {$name} » n’appartient pas à la grille de sorts de la classe du PNJ.",
                ]);
            }

            $chosen = null;
            foreach ($candidates as $slot) {
                $key = ((int) $slot->character_level).':'.((int) $slot->slot_index);
                if (! isset($usedSlots[$key])) {
                    $chosen = $slot;
                    $usedSlots[$key] = true;
                    break;
                }
            }

            if ($chosen === null) {
                $name = Spell::query()->whereKey($spellId)->value('name') ?? "#{$spellId}";
                throw ValidationException::withMessages([
                    'spells' => "« {$name} » : tous les emplacements possibles sont déjà pris.",
                ]);
            }

            $attachments[] = [
                'spell_id' => (int) $chosen->spell_id,
                'character_level' => (int) $chosen->character_level,
                'slot_index' => (int) $chosen->slot_index,
            ];
        }

        return $attachments;
    }

    /**
     * @param  list<array{spell_id: int, character_level: int, slot_index: int}>  $attachments
     */
    public static function sync(Npc $npc, array $attachments): void
    {
        $breedId = $npc->breed_id;
        if ($breedId === null && $attachments !== []) {
            throw ValidationException::withMessages([
                'spells' => 'Ce PNJ n’a pas de classe : impossible d’attacher des sorts de grimoire.',
            ]);
        }

        $payload = [];
        $usedSlots = [];

        foreach ($attachments as $row) {
            $spellId = (int) ($row['spell_id'] ?? 0);
            $level = (int) ($row['character_level'] ?? 0);
            $slotIndex = (int) ($row['slot_index'] ?? 0);
            if ($spellId <= 0 || $level <= 0 || $slotIndex <= 0) {
                continue;
            }

            $key = $level.':'.$slotIndex;
            if (isset($usedSlots[$key])) {
                throw ValidationException::withMessages([
                    'spells' => 'Deux variantes pour le même emplacement de classe : impossible.',
                ]);
            }
            $usedSlots[$key] = true;

            if ($breedId !== null) {
                $allowed = BreedSpellPivot::query()
                    ->where('breed_id', $breedId)
                    ->where('character_level', $level)
                    ->where('slot_index', $slotIndex)
                    ->where('spell_id', $spellId)
                    ->exists();
                if (! $allowed) {
                    throw ValidationException::withMessages([
                        'spells' => "Sort #{$spellId} hors grille classe (niv. {$level}, emplacement {$slotIndex}).",
                    ]);
                }
            }

            $payload[$spellId] = [
                'character_level' => $level,
                'slot_index' => $slotIndex,
            ];
        }

        DB::transaction(function () use ($npc, $payload): void {
            $npc->spells()->sync($payload);

            // Garantit qu’aucun kit bestiaire ne reste sur la créature du PNJ.
            if ($npc->creature_id) {
                DB::table('creature_spell')->where('creature_id', $npc->creature_id)->delete();
            }
        });
    }
}
