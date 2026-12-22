<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Models\Entity\Language;
use App\Models\Entity\Npc;
use App\Services\Characteristic\Domain\LevelDomainResolver;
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
        private readonly LevelDomainResolver $levelDomain,
    ) {}

    public function apply(Npc $npc): void
    {
        if (! is_array($npc->career)) {
            return;
        }

        $career = NpcCareer::fromArray($npc->career);
        $presented = $this->resolver->present($career, $this->context($npc));
        $active = $this->resolver->active($presented, $this->projectionLevel($npc));

        $this->syncClassSpells($npc, $active['class_spells']);
        $this->syncCreatureSpells($npc, $active['creature_spells']);
        $this->syncLanguages($npc, $active['languages']);
        $this->syncTraits($npc, $active['traits']);
        if ($career->definesAbilityScores()) {
            $this->syncScores($npc, $active['scores']);
        }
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
            if (NpcStatOverrides::isOverridden($npc, $ability)) {
                continue;
            }
            if (($cell['forced'] ?? false) === true) {
                $payload[$ability] = (string) $cell['value'];
            } else {
                $payload[$ability] = null;
            }
            if (! NpcStatOverrides::isOverridden($npc, $context) && $this->contextIsCareerDelta($creature->{$context}, (int) $cell['value'])) {
                $payload[$context] = null;
            }
        }
        if ($payload !== []) {
            $creature->update($payload);
        }
    }

    /**
     * L’ancien encodage rangeait le score de carrière dans le contexte (score − 8).
     */
    private function contextIsCareerDelta(mixed $context, int $score): bool
    {
        if ($context === null || $context === '') {
            return false;
        }
        if (! is_numeric($context)) {
            return false;
        }

        return (int) $context === $score - 8;
    }

    /**
     * Plus haut niveau listé par la créature, borné à la carrière 1–20.
     *
     * Une fourchette `1|7` projette le palier 7 ; la fiche filtre ensuite au niveau lu.
     */
    public function projectionLevel(Npc $npc): int
    {
        $levels = $this->levelDomain->resolve($npc->creature?->level ?? '1');
        $max = $levels === [] ? 1 : max($levels);

        return max(1, min(20, $max));
    }
}
