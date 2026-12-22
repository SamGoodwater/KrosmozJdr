<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Models\Entity\Language;
use App\Models\Entity\Npc;
use Illuminate\Support\Facades\DB;

/**
 * Reprend un PNJ déjà saisi (grimoire, langues, traits, scores) dans une carrière.
 *
 * Les chiffres ne bougent pas : les scores explicites deviennent un total forcé au niveau 1.
 *
 * @example $career = app(NpcCareerMigrator::class)->fromNpc($npc)
 */
final class NpcCareerMigrator
{
    public function fromNpc(Npc $npc): NpcCareer
    {
        $levels = [];

        $npc->loadMissing(['spells', 'languages', 'creature.creatureTraits', 'specialization.capabilities', 'specialization.aptitudes']);

        foreach ($npc->spells as $spell) {
            $level = (int) ($spell->pivot->character_level ?? 0);
            $slot = (int) ($spell->pivot->slot_index ?? 0);
            if ($level < 1 || $slot < 1) {
                continue;
            }
            $levels[$level]['spells'][] = ['slot' => $slot, 'spell_id' => (int) $spell->id];
        }

        $style = is_string($npc->getAttributes()['specialization_style'] ?? null)
            ? $npc->getAttributes()['specialization_style']
            : null;
        if (is_string($style) && $style !== '') {
            $levels[3]['style'] = $style;
        }

        $picks = $npc->getAttributes()['specialization_picks'] ?? null;
        if (is_string($picks)) {
            $decoded = json_decode($picks, true);
            $picks = is_array($decoded) ? $decoded : [];
        }
        if (is_array($picks)) {
            $this->placePicks($npc, $picks, $levels);
        }

        $commonId = Language::query()->whereRaw('LOWER(name) = ?', ['commun'])->value('id');
        foreach ($npc->languages as $language) {
            if ($commonId !== null && (int) $language->id === (int) $commonId) {
                continue;
            }
            $levels[1]['additions'][] = ['type' => 'language', 'id' => (int) $language->id];
        }
        if ($commonId !== null && $npc->languages->isNotEmpty() && ! $npc->languages->contains('id', (int) $commonId)) {
            $levels[1]['removals'][] = ['type' => 'common'];
        }

        foreach ($npc->creature?->creatureTraits ?? [] as $trait) {
            $levels[1]['additions'][] = ['type' => 'trait', 'id' => (int) $trait->id];
        }

        $creature = $npc->creature;
        if ($creature !== null) {
            $stats = [];
            foreach (NpcCareerRules::ABILITIES as $ability) {
                $raw = $creature->getAttribute($ability);
                if (is_numeric($raw) && (float) $raw != 0.0) {
                    $stats[$ability] = ['mode' => 'forced', 'value' => (int) $raw];

                    continue;
                }
                $context = $creature->getAttribute($ability.'_context');
                if (is_numeric($context)) {
                    $stats[$ability] = ['mode' => 'bonus', 'value' => (int) $context];
                }
            }
            if ($stats !== []) {
                $levels[1]['stats'] = array_merge($levels[1]['stats'] ?? [], $stats);
            }
        }

        return NpcCareer::fromArray(['levels' => $levels]);
    }

    /**
     * Écrit la carrière de chaque PNJ qui n’en a pas encore, à partir des colonnes historiques.
     */
    public function migrateMissing(): void
    {
        if (! DB::getSchemaBuilder()->hasColumn('npcs', 'career')) {
            return;
        }

        Npc::query()->whereNull('career')->orderBy('id')->each(function (Npc $npc): void {
            $npc->career = $this->fromNpc($npc)->toArray();
            $npc->save();
        });
    }

    /**
     * @param  array<string, mixed>  $picks
     * @param  array<int, array<string, mixed>>  $levels
     */
    private function placePicks(Npc $npc, array $picks, array &$levels): void
    {
        $capabilityLevels = [];
        foreach ($npc->specialization?->capabilities ?? [] as $capability) {
            $capabilityLevels[(int) $capability->id] = (int) ($capability->pivot->level ?? 1);
        }
        $aptitudeLevels = [];
        foreach ($npc->specialization?->aptitudes ?? [] as $aptitude) {
            $aptitudeLevels[(int) $aptitude->id] = (int) ($aptitude->pivot->level ?? 1);
        }

        $progression = app(SpecializationProgressionCatalog::class)->forSpecialization($npc->specialization);
        foreach ($picks['capability_ids'] ?? [] as $id) {
            $id = (int) $id;
            $level = $capabilityLevels[$id] ?? 1;
            if (! in_array($level, NpcCareerRules::SPEC_LEVELS, true)) {
                $level = 1;
            }
            $offer = is_array($progression['levels'][$level] ?? null) ? $progression['levels'][$level] : [];
            $imposed = 0;
            foreach ($offer['capabilities'] ?? [] as $capability) {
                if (($capability['imposed'] ?? false) === true) {
                    $imposed++;
                }
            }
            $quota = max(0, (int) ($offer['capacity_pick'] ?? 0) - $imposed);
            $kept = $levels[$level]['capabilities'] ?? [];
            if (count($kept) < $quota) {
                $levels[$level]['capabilities'][] = $id;
            } else {
                $levels[$level]['additions'][] = ['type' => 'capability', 'id' => $id];
            }
        }
        foreach ($picks['aptitude_ids'] ?? [] as $id) {
            $id = (int) $id;
            $level = $aptitudeLevels[$id] ?? 1;
            if (! in_array($level, NpcCareerRules::SPEC_LEVELS, true)) {
                $level = 1;
            }
            $offer = is_array($progression['levels'][$level] ?? null) ? $progression['levels'][$level] : [];
            $quota = (int) ($offer['aptitude_pick'] ?? 0);
            $kept = $levels[$level]['aptitudes'] ?? [];
            if (count($kept) < $quota) {
                $levels[$level]['aptitudes'][] = $id;
            } else {
                $levels[$level]['additions'][] = ['type' => 'aptitude', 'id' => $id];
            }
        }
    }
}
