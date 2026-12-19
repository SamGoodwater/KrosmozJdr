<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Models\Entity\Language;
use App\Models\Entity\Npc;
use App\Support\Creature\CreatureComposableColumns;
use App\Support\Npc\NpcStatOverrides;

/**
 * Projette la tranche active de la carrière vers les tables déjà lues par le reste de l’application.
 *
 * @example app(NpcCareerApplier::class)->apply($npc)
 */
final class NpcCareerApplier
{
    public function __construct(
        private readonly NpcCareerResolver $resolver,
        private readonly SpecializationProgressionCatalog $specializations,
    ) {}

    public function apply(Npc $npc): void
    {
        if (! is_array($npc->career)) {
            return;
        }

        $career = NpcCareer::fromArray($npc->career);
        $presented = $this->resolver->present($career, $this->context($npc));
        $level = (int) ($npc->creature?->level ?? 1);
        $active = $this->resolver->active($presented, $level > 0 ? $level : 1);

        $this->syncClassSpells($npc, $active['class_spells']);
        $this->syncCreatureSpells($npc, $active['creature_spells']);
        $this->syncLanguages($npc, $active['languages']);
        $this->syncTraits($npc, $active['traits']);
        $this->syncScores($npc, $active['scores']);
    }

    public function context(Npc $npc): NpcCareerContext
    {
        $npc->loadMissing(['breed.capabilities', 'breed.languages', 'specialization.capabilities', 'specialization.aptitudes']);
        $progression = $this->specializations->forSpecialization($npc->specialization);
        $passive = null;
        $classCapabilities = [];
        foreach ($npc->breed?->capabilities ?? [] as $capability) {
            if ($capability->is_passive) {
                $passive = ['id' => (int) $capability->id, 'name' => (string) $capability->name];

                continue;
            }
            $capLevel = (int) $capability->level;
            if (in_array($capLevel, NpcCareerRules::CLASS_CAPABILITY_LEVELS, true)) {
                $classCapabilities[] = [
                    'id' => (int) $capability->id,
                    'name' => (string) $capability->name,
                    'level' => $capLevel,
                ];
            }
        }

        $commonId = Language::query()->where('name', 'Commun')->value('id');
        $classLanguages = [];
        foreach ($npc->breed?->languages ?? [] as $language) {
            $classLanguages[] = [
                'id' => (int) $language->id,
                'name' => (string) $language->name,
            ];
        }

        return new NpcCareerContext(
            $passive,
            $classCapabilities,
            $progression,
            $commonId !== null ? (int) $commonId : null,
            $classLanguages,
        );
    }

    /**
     * @param  list<array<string, mixed>>  $spells
     */
    private function syncClassSpells(Npc $npc, array $spells): void
    {
        $payload = [];
        foreach ($spells as $spell) {
            if (($spell['origin'] ?? '') !== 'class' || $spell['slot_index'] === null) {
                continue;
            }
            $payload[(int) $spell['spell_id']] = [
                'character_level' => (int) $spell['character_level'],
                'slot_index' => (int) $spell['slot_index'],
            ];
        }
        $npc->spells()->sync($payload);
    }

    /**
     * @param  list<array<string, mixed>>  $spells
     */
    private function syncCreatureSpells(Npc $npc, array $spells): void
    {
        $creature = $npc->creature;
        if ($creature === null) {
            return;
        }
        $ids = [];
        foreach ($spells as $spell) {
            $ids[(int) $spell['spell_id']] = [];
        }
        $creature->spells()->sync($ids);
    }

    /**
     * @param  list<array<string, mixed>>  $languages
     */
    private function syncLanguages(Npc $npc, array $languages): void
    {
        $sync = [];
        $order = 0;
        foreach ($languages as $language) {
            $sync[(int) $language['id']] = ['sort_order' => $order];
            $order++;
        }
        $npc->languages()->sync($sync);
    }

    /**
     * @param  list<array<string, mixed>>  $traits
     */
    private function syncTraits(Npc $npc, array $traits): void
    {
        $creature = $npc->creature;
        if ($creature === null) {
            return;
        }
        $ids = [];
        foreach ($traits as $trait) {
            $ids[(int) $trait['id']] = [];
        }
        $creature->creatureTraits()->sync($ids);
    }

    /**
     * @param  array<string, array{value: int, forced: bool}>  $scores
     */
    private function syncScores(Npc $npc, array $scores): void
    {
        $creature = $npc->creature;
        if ($creature === null || $scores === []) {
            return;
        }
        $payload = [];
        foreach (NpcCareerRules::ABILITIES as $ability) {
            $cell = $scores[$ability] ?? null;
            if (! is_array($cell)) {
                continue;
            }
            $context = CreatureComposableColumns::contextColumn($ability);
            if (NpcStatOverrides::isOverridden($npc, $ability) || NpcStatOverrides::isOverridden($npc, $context)) {
                continue;
            }
            if (($cell['forced'] ?? false) === true) {
                $payload[$ability] = (string) $cell['value'];
                $payload[$context] = null;
            } else {
                $payload[$ability] = null;
                $delta = (int) $cell['value'] - 8;
                $payload[$context] = $delta === 0 ? null : (string) $delta;
            }
        }
        if ($payload !== []) {
            $creature->update($payload);
        }
    }
}
