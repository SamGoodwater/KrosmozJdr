<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Models\Entity\Breed;
use App\Models\Entity\Npc;

/**
 * Charge utile d’édition : menus de classe et de spécialisation, plus le barème.
 *
 * @example app(NpcProgressionPresenter::class)->forNpc($npc)
 */
final class NpcProgressionPresenter
{
    public function __construct(private readonly SpecializationProgressionCatalog $specializations) {}

    /**
     * @return array<string, mixed>
     */
    public function forNpc(Npc $npc): array
    {
        return [
            'points' => NpcCareerRules::SPEC_POINTS,
            'abilities' => NpcCareerRules::abilityOptions(),
            'skills' => NpcCareerRules::skillOptions(),
            'spell_levels' => NpcCareerRules::SPELL_LEVELS,
            'spec_levels' => NpcCareerRules::SPEC_LEVELS,
            'ability_levels' => NpcCareerRules::ABILITY_LEVELS,
            'class' => $this->classPayload($npc->breed),
            'specialization' => $this->specializations->forSpecialization($npc->specialization),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function classPayload(?Breed $breed): ?array
    {
        if ($breed === null) {
            return null;
        }

        $capabilities = $breed->relationLoaded('capabilities')
            ? $breed->capabilities
            : $breed->capabilities()->get();

        $passive = null;
        $classCapabilities = [];
        foreach ($capabilities as $capability) {
            $row = [
                'id' => (int) $capability->id,
                'name' => (string) $capability->name,
                'level' => (int) $capability->level,
            ];
            if ($capability->is_passive) {
                $passive = $row;

                continue;
            }
            if (in_array((int) $capability->level, NpcCareerRules::CLASS_CAPABILITY_LEVELS, true)) {
                $classCapabilities[] = $row;
            }
        }

        $spells = $breed->relationLoaded('spells') ? $breed->spells : $breed->spells()->get();
        $groups = [];
        foreach ($spells as $spell) {
            $pivot = $spell->pivot;
            $level = (int) ($pivot->character_level ?? 0);
            $slot = (int) ($pivot->slot_index ?? 0);
            if ($level <= 0 || $slot <= 0 || ($level === 0)) {
                continue;
            }
            if (! in_array($level, NpcCareerRules::SPELL_LEVELS, true)) {
                continue;
            }
            if ($level === 1 && ($slot < 1 || $slot > 3)) {
                continue;
            }
            if ($level !== 1 && $slot !== 1) {
                continue;
            }
            $key = $level.':'.$slot;
            $groups[$key] ??= [
                'character_level' => $level,
                'slot_index' => $slot,
                'spells' => [],
            ];
            $groups[$key]['spells'][] = [
                'id' => (int) $spell->id,
                'name' => (string) $spell->name,
            ];
        }

        return [
            'passive' => $passive,
            'capabilities' => $classCapabilities,
            'spell_slots' => array_values($groups),
            'life_dice' => $breed->life_dice ?? null,
        ];
    }
}
