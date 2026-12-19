<?php

declare(strict_types=1);

namespace App\Support\Npc;

use App\Http\Resources\Entity\AptitudeResource;
use App\Http\Resources\Entity\CapabilityResource;
use App\Http\Resources\Entity\SpellResource;
use App\Models\Entity\Aptitude;
use App\Models\Entity\Capability;
use App\Models\Entity\Npc;
use App\Models\Entity\Spell;
use App\Models\User;
use App\Support\Entity\ItemBonusEntries;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerApplier;
use App\Support\Npc\Career\NpcCareerRules;
use App\Support\Npc\Career\NpcCareerSheet;
use App\Support\Spell\SpellImageFallback;
use Illuminate\Http\Request;

/**
 * Grille Full des sorts, capacités et aptitudes d’un PNJ : classe / spé d’abord, ajouts ensuite.
 *
 * @example app(NpcGrimoirePresenter::class)->forNpc($npc, $request)
 */
final class NpcGrimoirePresenter
{
    public function __construct(
        private readonly NpcCareerSheet $careerSheet,
        private readonly NpcCareerApplier $applier,
    ) {}

    /**
     * @return array{
     *     class_spells: list<array<string, mixed>>,
     *     extra_spells: list<array<string, mixed>>,
     *     capabilities: list<array<string, mixed>>,
     *     extra_capabilities: list<array<string, mixed>>,
     *     aptitudes: list<array<string, mixed>>,
     *     extra_aptitudes: list<array<string, mixed>>
     * }
     */
    public function forNpc(Npc $npc, Request $request): array
    {
        $viewer = $request->user();
        $revealHidden = $viewer?->can('update', $npc) === true;
        $npc->loadMissing([
            'creature.spells',
            'creature.items',
            'spells',
            'breed.spells',
            'breed.capabilities',
            'specialization.capabilities',
            'specialization.aptitudes',
        ]);

        $sheet = is_array($npc->career)
            ? $this->careerSheet->forNpc($npc, $viewer, $revealHidden)
            : null;
        $presented = is_array($sheet['presented'] ?? null) ? $sheet['presented'] : [];

        $classSpellRows = $this->withOriginLabel($this->classSpellRows($npc, $presented, $viewer, $revealHidden));
        $extraSpellRows = $this->withOriginLabel($this->extraSpellRows($npc, $presented));
        $capabilityRows = $this->withOriginLabel($this->capabilityRows($presented));
        [$itemSpellRows, $itemCapabilityRows] = $this->itemGrantRows($npc);

        $seenSpellIds = $this->idsFromRows([...$classSpellRows, ...$extraSpellRows], 'spell_id');
        $seenCapabilityIds = $this->idsFromRows($capabilityRows, 'id');
        $itemSpellRows = array_values(array_filter(
            $itemSpellRows,
            static fn (array $row): bool => ! in_array((int) $row['spell_id'], $seenSpellIds, true),
        ));
        $itemCapabilityRows = array_values(array_filter(
            $itemCapabilityRows,
            static fn (array $row): bool => ! in_array((int) $row['id'], $seenCapabilityIds, true),
        ));

        $grantedCapabilityRows = array_values(array_filter(
            $capabilityRows,
            static fn (array $row): bool => ($row['origin'] ?? '') !== 'addition',
        ));
        $extraCapabilityRows = array_values(array_filter(
            $capabilityRows,
            static fn (array $row): bool => ($row['origin'] ?? '') === 'addition',
        ));

        $spellIds = $this->idsFromRows([...$classSpellRows, ...$extraSpellRows, ...$itemSpellRows], 'spell_id');
        $capabilityIds = $this->idsFromRows([...$capabilityRows, ...$itemCapabilityRows], 'id');
        $spells = $this->spellsById($spellIds, $viewer, $revealHidden);
        $capabilities = $this->capabilitiesById($capabilityIds, $viewer, $revealHidden);
        $variantMap = $this->variantMap($npc, $viewer, $revealHidden);
        $choiceMap = $this->capabilityChoiceMap($npc, $viewer, $revealHidden);

        $granted = $this->decorateCapabilities($grantedCapabilityRows, $capabilities, $choiceMap, $request, false);
        usort($granted, static function (array $left, array $right): int {
            return [(int) ($left['acquired_level'] ?? 0), (int) ($left['id'] ?? 0)]
                <=> [(int) ($right['acquired_level'] ?? 0), (int) ($right['id'] ?? 0)];
        });
        $pending = $this->pendingCapabilitySlots($npc, $granted, $choiceMap);

        $aptitudeRows = $this->withOriginLabel($this->aptitudeRows($presented));
        $grantedAptitudeRows = array_values(array_filter(
            $aptitudeRows,
            static fn (array $row): bool => ($row['origin'] ?? '') !== 'addition',
        ));
        $extraAptitudeRows = array_values(array_filter(
            $aptitudeRows,
            static fn (array $row): bool => ($row['origin'] ?? '') === 'addition',
        ));
        $aptitudeIds = $this->idsFromRows($aptitudeRows, 'id');
        $aptitudes = $this->aptitudesById($aptitudeIds, $viewer, $revealHidden);
        $aptitudeChoiceMap = $this->aptitudeChoiceMap($npc, $viewer, $revealHidden);
        $grantedAptitudes = $this->decorateAptitudes($grantedAptitudeRows, $aptitudes, $aptitudeChoiceMap, $request, false);
        usort($grantedAptitudes, static function (array $left, array $right): int {
            return [(int) ($left['acquired_level'] ?? 0), (int) ($left['id'] ?? 0)]
                <=> [(int) ($right['acquired_level'] ?? 0), (int) ($right['id'] ?? 0)];
        });
        $pendingAptitudes = $this->pendingAptitudeSlots($npc, $grantedAptitudes, $aptitudeChoiceMap);

        return [
            'class_spells' => $this->decorateSpells($classSpellRows, $spells, $variantMap, $request, false),
            'extra_spells' => $this->decorateSpells([...$extraSpellRows, ...$itemSpellRows], $spells, [], $request, true),
            'capabilities' => [...$granted, ...$pending],
            'extra_capabilities' => $this->decorateCapabilities([...$extraCapabilityRows, ...$itemCapabilityRows], $capabilities, [], $request, true),
            'aptitudes' => [...$grantedAptitudes, ...$pendingAptitudes],
            'extra_aptitudes' => $this->decorateAptitudes($extraAptitudeRows, $aptitudes, [], $request, true),
        ];
    }

    /**
     * Tous les emplacements de classe, y compris ceux pas encore atteints.
     * Un trou de carrière montre la première variante, sans l’enregistrer.
     *
     * @param  array<string, mixed>  $presented
     * @return list<array<string, mixed>>
     */
    private function classSpellRows(Npc $npc, array $presented, ?User $viewer, bool $revealHidden): array
    {
        $chosen = [];
        foreach ($presented['class_spells'] ?? [] as $row) {
            if (($row['origin'] ?? '') !== 'class') {
                continue;
            }
            $spellId = (int) ($row['spell_id'] ?? 0);
            $level = (int) ($row['character_level'] ?? 0);
            $slot = (int) ($row['slot_index'] ?? 0);
            if ($spellId <= 0 || $level <= 0 || $slot <= 0) {
                continue;
            }
            $chosen[$level.':'.$slot] = $spellId;
        }
        if ($chosen === []) {
            foreach ($npc->spells as $spell) {
                $level = (int) ($spell->pivot->character_level ?? 0);
                $slot = (int) ($spell->pivot->slot_index ?? 0);
                if ($level <= 0 || $slot <= 0) {
                    continue;
                }
                $chosen[$level.':'.$slot] = (int) $spell->id;
            }
        }

        $slots = $this->breedSpellSlots($npc, $viewer, $revealHidden);
        $rows = [];
        foreach ($slots as $slot) {
            $level = $slot['character_level'];
            $index = $slot['slot_index'];
            $key = $level.':'.$index;
            $spellId = $chosen[$key] ?? $slot['default_spell_id'];
            if ($spellId <= 0) {
                continue;
            }
            $rows[] = [
                'spell_id' => $spellId,
                'character_level' => $level,
                'slot_index' => $index,
                'origin' => 'class',
                'acquired_level' => $level,
                'stored' => isset($chosen[$key]),
            ];
            unset($chosen[$key]);
        }
        foreach ($chosen as $key => $spellId) {
            [$level, $slot] = array_map('intval', explode(':', (string) $key));
            if ($spellId <= 0 || $level <= 0 || $slot <= 0) {
                continue;
            }
            $rows[] = [
                'spell_id' => $spellId,
                'character_level' => $level,
                'slot_index' => $slot,
                'origin' => 'class',
                'acquired_level' => $level,
                'stored' => true,
            ];
        }
        usort($rows, static function (array $left, array $right): int {
            return [$left['character_level'], $left['slot_index']] <=> [$right['character_level'], $right['slot_index']];
        });

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $presented
     * @return list<array<string, mixed>>
     */
    private function extraSpellRows(Npc $npc, array $presented): array
    {
        $rows = [];
        $seen = [];
        foreach ($presented['creature_spells'] ?? [] as $row) {
            $spellId = (int) ($row['spell_id'] ?? 0);
            if ($spellId <= 0 || isset($seen[$spellId]) || ($row['removed_at'] ?? null) !== null) {
                continue;
            }
            $seen[$spellId] = true;
            $rows[] = [
                'spell_id' => $spellId,
                'character_level' => null,
                'slot_index' => null,
                'origin' => 'addition',
                'acquired_level' => (int) ($row['acquired_level'] ?? 1),
            ];
        }
        foreach ($presented['class_spells'] ?? [] as $row) {
            if (($row['origin'] ?? '') !== 'addition') {
                continue;
            }
            $spellId = (int) ($row['spell_id'] ?? 0);
            if ($spellId <= 0 || isset($seen[$spellId]) || ($row['removed_at'] ?? null) !== null) {
                continue;
            }
            $seen[$spellId] = true;
            $rows[] = [
                'spell_id' => $spellId,
                'character_level' => null,
                'slot_index' => null,
                'origin' => 'addition',
                'acquired_level' => (int) ($row['acquired_level'] ?? 1),
            ];
        }
        if ($rows !== []) {
            return $rows;
        }

        foreach ($npc->creature?->spells ?? [] as $spell) {
            $spellId = (int) $spell->id;
            if ($spellId <= 0 || isset($seen[$spellId])) {
                continue;
            }
            $seen[$spellId] = true;
            $rows[] = [
                'spell_id' => $spellId,
                'character_level' => null,
                'slot_index' => null,
                'origin' => 'addition',
                'acquired_level' => 1,
            ];
        }

        return $rows;
    }

    /**
     * Capacités de classe et de spécialisation, y compris les paliers futurs.
     *
     * @param  array<string, mixed>  $presented
     * @return list<array<string, mixed>>
     */
    private function capabilityRows(array $presented): array
    {
        $rows = [];
        foreach ($presented['capabilities'] ?? [] as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $removed = $row['removed_at'] ?? null;
            if ($removed !== null) {
                continue;
            }
            $rows[] = [
                'id' => $id,
                'origin' => (string) ($row['origin'] ?? 'class'),
                'acquired_level' => (int) ($row['acquired_level'] ?? 1),
            ];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $presented
     * @return list<array<string, mixed>>
     */
    private function aptitudeRows(array $presented): array
    {
        $rows = [];
        foreach ($presented['aptitudes'] ?? [] as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $removed = $row['removed_at'] ?? null;
            if ($removed !== null) {
                continue;
            }
            $rows[] = [
                'id' => $id,
                'origin' => (string) ($row['origin'] ?? 'specialization'),
                'acquired_level' => (int) ($row['acquired_level'] ?? 1),
            ];
        }

        return $rows;
    }

    /**
     * Sorts et capacités accordés par les pièces actuellement portées.
     *
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>}
     */
    private function itemGrantRows(Npc $npc): array
    {
        $spellRows = [];
        $capabilityRows = [];
        $seenSpells = [];
        $seenCapabilities = [];

        foreach ($npc->creature?->items ?? [] as $item) {
            if (! (bool) ($item->pivot->equipped ?? false)) {
                continue;
            }
            $source = (string) $item->name;
            foreach (ItemBonusEntries::normalize($item->bonus_entries) as $entry) {
                $type = (string) ($entry['type'] ?? '');
                $entityId = (int) ($entry['entity_id'] ?? 0);
                if ($entityId <= 0) {
                    continue;
                }
                if ($type === ItemBonusEntries::TYPE_SPELL && ! isset($seenSpells[$entityId])) {
                    $seenSpells[$entityId] = true;
                    $spellRows[] = [
                        'spell_id' => $entityId,
                        'character_level' => null,
                        'slot_index' => null,
                        'origin' => 'item',
                        'origin_source' => $source,
                        'origin_label' => $this->originLabel('item', $source),
                        'acquired_level' => 1,
                    ];
                }
                if ($type === ItemBonusEntries::TYPE_CAPABILITY && ! isset($seenCapabilities[$entityId])) {
                    $seenCapabilities[$entityId] = true;
                    $capabilityRows[] = [
                        'id' => $entityId,
                        'origin' => 'item',
                        'origin_source' => $source,
                        'origin_label' => $this->originLabel('item', $source),
                        'acquired_level' => 1,
                    ];
                }
            }
        }

        return [$spellRows, $capabilityRows];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function withOriginLabel(array $rows): array
    {
        return array_map(function (array $row): array {
            $origin = (string) ($row['origin'] ?? '');
            $row['origin_label'] = $this->originLabel($origin, isset($row['origin_source']) ? (string) $row['origin_source'] : null);

            return $row;
        }, $rows);
    }

    private function originLabel(string $origin, ?string $source = null): string
    {
        return match ($origin) {
            'specialization', 'signature' => 'Spécialisation',
            'item' => $source !== null && $source !== '' ? 'Équipement · '.$source : 'Équipement',
            'addition' => 'Manuel',
            default => 'Classe',
        };
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<int, Spell>  $spells
     * @param  array<string, list<array{id: int, name: string, image: string|null}>>  $variantMap
     * @return list<array<string, mixed>>
     */
    private function decorateSpells(array $rows, array $spells, array $variantMap, Request $request, bool $extra): array
    {
        $out = [];
        foreach ($rows as $row) {
            $spellId = (int) $row['spell_id'];
            $spell = $spells[$spellId] ?? null;
            if ($spell === null) {
                continue;
            }
            $key = ((int) ($row['character_level'] ?? 0)).':'.((int) ($row['slot_index'] ?? 0));
            $origin = (string) ($row['origin'] ?? '');
            $out[] = [
                ...$row,
                'kind' => $origin === 'item' ? 'item' : ($extra ? 'extra' : 'class'),
                'stored' => (bool) ($row['stored'] ?? true),
                'spell' => (new SpellResource($spell))->resolve($request),
                'variants' => $extra ? [] : ($variantMap[$key] ?? []),
            ];
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<int, Capability>  $capabilities
     * @param  array<int, list<array{id: int, name: string, image: string|null}>>  $choiceMap
     * @return list<array<string, mixed>>
     */
    private function decorateCapabilities(array $rows, array $capabilities, array $choiceMap, Request $request, bool $extra): array
    {
        $out = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $capability = $capabilities[$id] ?? null;
            if ($capability === null) {
                continue;
            }
            $origin = (string) $row['origin'];
            $level = (int) $row['acquired_level'];
            $out[] = [
                ...$row,
                'kind' => $origin === 'item' ? 'item' : ($extra ? 'extra' : 'granted'),
                'capability' => (new CapabilityResource($capability))->resolve($request),
                'variants' => (! $extra && $origin === 'specialization')
                    ? ($choiceMap[$level] ?? [])
                    : [],
            ];
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<int, Aptitude>  $aptitudes
     * @param  array<int, list<array{id: int, name: string, image: string|null}>>  $choiceMap
     * @return list<array<string, mixed>>
     */
    private function decorateAptitudes(array $rows, array $aptitudes, array $choiceMap, Request $request, bool $extra): array
    {
        $out = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $aptitude = $aptitudes[$id] ?? null;
            if ($aptitude === null) {
                continue;
            }
            $origin = (string) $row['origin'];
            $level = (int) $row['acquired_level'];
            $out[] = [
                ...$row,
                'kind' => $extra ? 'extra' : 'granted',
                'aptitude' => (new AptitudeResource($aptitude))->resolve($request),
                'variants' => (! $extra && $origin === 'specialization')
                    ? ($choiceMap[$level] ?? [])
                    : [],
            ];
        }

        return $out;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, Spell>
     */
    private function spellsById(array $ids, ?User $viewer, bool $revealHidden): array
    {
        if ($ids === []) {
            return [];
        }
        $query = Spell::query()->whereIn('id', $ids)->with(['spellTypes', 'effects.degrees.effectSubEffects.subEffect']);
        if (! $revealHidden) {
            $query->visibleToUser($viewer);
        }

        return $query->get()->keyBy('id')->all();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, Capability>
     */
    private function capabilitiesById(array $ids, ?User $viewer, bool $revealHidden): array
    {
        if ($ids === []) {
            return [];
        }
        $query = Capability::query()->whereIn('id', $ids);
        if (! $revealHidden) {
            $query->visibleToUser($viewer);
        }

        return $query->get()->keyBy('id')->all();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, Aptitude>
     */
    private function aptitudesById(array $ids, ?User $viewer, bool $revealHidden): array
    {
        if ($ids === []) {
            return [];
        }
        $query = Aptitude::query()->whereIn('id', $ids);
        if (! $revealHidden) {
            $query->visibleToUser($viewer);
        }

        return $query->get()->keyBy('id')->all();
    }

    /**
     * @return array<string, list<array{id: int, name: string, image: string|null}>>
     */
    private function variantMap(Npc $npc, ?User $viewer, bool $revealHidden): array
    {
        $breed = $npc->breed;
        if ($breed === null) {
            return [];
        }
        $query = $breed->spells();
        if (! $revealHidden) {
            $query->visibleToUser($viewer);
        }
        $spells = $query->orderBy('breed_spell.choice_order')->get();
        $map = [];
        foreach ($spells as $spell) {
            $level = (int) ($spell->pivot->character_level ?? 0);
            $slot = (int) ($spell->pivot->slot_index ?? 0);
            if ($level <= 0 || $slot <= 0 || ! in_array($level, NpcCareerRules::SPELL_LEVELS, true)) {
                continue;
            }
            $map[$level.':'.$slot][] = [
                'id' => (int) $spell->id,
                'name' => (string) $spell->name,
                'image' => SpellImageFallback::displayUrl($spell),
            ];
        }

        return $map;
    }

    /**
     * @return array<int, list<array{id: int, name: string, image: string|null}>>
     */
    private function capabilityChoiceMap(Npc $npc, ?User $viewer, bool $revealHidden): array
    {
        $context = $this->applier->context($npc);
        $progression = $context->specialization;
        if (! is_array($progression)) {
            return [];
        }
        $style = is_array($npc->career) ? (NpcCareer::fromArray($npc->career)->style()) : null;
        $ids = [];
        $byLevel = [];
        foreach (NpcCareerRules::SPEC_LEVELS as $level) {
            $offer = $progression['levels'][$level] ?? $progression['levels'][(string) $level] ?? null;
            if (! is_array($offer)) {
                continue;
            }
            foreach ($offer['capabilities'] ?? [] as $capability) {
                if (($capability['imposed'] ?? false) === true) {
                    continue;
                }
                if (! NpcCareerRules::offerMatchesStyle($capability['style'] ?? null, $style)) {
                    continue;
                }
                $id = (int) ($capability['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $ids[$id] = true;
                $byLevel[$level][] = $id;
            }
        }
        $models = $this->capabilitiesById(array_keys($ids), $viewer, $revealHidden);
        $map = [];
        foreach ($byLevel as $level => $levelIds) {
            foreach ($levelIds as $id) {
                $capability = $models[$id] ?? null;
                if ($capability === null) {
                    continue;
                }
                $map[$level][] = [
                    'id' => (int) $capability->id,
                    'name' => (string) $capability->name,
                    'image' => $capability->image,
                ];
            }
        }

        return $map;
    }

    /**
     * @return array<int, list<array{id: int, name: string, image: string|null}>>
     */
    private function aptitudeChoiceMap(Npc $npc, ?User $viewer, bool $revealHidden): array
    {
        $context = $this->applier->context($npc);
        $progression = $context->specialization;
        if (! is_array($progression)) {
            return [];
        }
        $style = is_array($npc->career) ? (NpcCareer::fromArray($npc->career)->style()) : null;
        $ids = [];
        $byLevel = [];
        foreach (NpcCareerRules::SPEC_LEVELS as $level) {
            $offer = $progression['levels'][$level] ?? $progression['levels'][(string) $level] ?? null;
            if (! is_array($offer)) {
                continue;
            }
            foreach ($offer['aptitudes'] ?? [] as $aptitude) {
                if (! NpcCareerRules::offerMatchesStyle($aptitude['style'] ?? null, $style)) {
                    continue;
                }
                $id = (int) ($aptitude['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $ids[$id] = true;
                $byLevel[$level][] = $id;
            }
        }
        $models = $this->aptitudesById(array_keys($ids), $viewer, $revealHidden);
        $map = [];
        foreach ($byLevel as $level => $levelIds) {
            foreach ($levelIds as $id) {
                $aptitude = $models[$id] ?? null;
                if ($aptitude === null) {
                    continue;
                }
                $map[$level][] = [
                    'id' => (int) $aptitude->id,
                    'name' => (string) $aptitude->name,
                    'image' => $aptitude->image,
                ];
            }
        }

        return $map;
    }

    /**
     * Emplacements de classe visibles, première variante en défaut.
     *
     * @return list<array{character_level: int, slot_index: int, default_spell_id: int}>
     */
    private function breedSpellSlots(Npc $npc, ?User $viewer, bool $revealHidden): array
    {
        $breed = $npc->breed;
        if ($breed === null) {
            return [];
        }
        $query = $breed->spells();
        if (! $revealHidden) {
            $query->visibleToUser($viewer);
        }
        $slots = [];
        foreach ($query->orderBy('breed_spell.choice_order')->get() as $spell) {
            $level = (int) ($spell->pivot->character_level ?? 0);
            $slot = (int) ($spell->pivot->slot_index ?? 0);
            if ($level <= 0 || $slot <= 0 || ! in_array($level, NpcCareerRules::SPELL_LEVELS, true)) {
                continue;
            }
            if ($level === 1 && ($slot < 1 || $slot > 3)) {
                continue;
            }
            if ($level !== 1 && $slot !== 1) {
                continue;
            }
            $key = $level.':'.$slot;
            $slots[$key] ??= [
                'character_level' => $level,
                'slot_index' => $slot,
                'default_spell_id' => (int) $spell->id,
            ];
        }
        $rows = array_values($slots);
        usort($rows, static function (array $left, array $right): int {
            return [$left['character_level'], $left['slot_index']] <=> [$right['character_level'], $right['slot_index']];
        });

        return $rows;
    }

    /**
     * Paliers de spécialisation encore sans choix : tuiles « À choisir ».
     *
     * @param  list<array<string, mixed>>  $granted
     * @param  array<int, list<array{id: int, name: string, image: string|null}>>  $choiceMap
     * @return list<array<string, mixed>>
     */
    private function pendingCapabilitySlots(Npc $npc, array $granted, array $choiceMap): array
    {
        $context = $this->applier->context($npc);
        $progression = $context->specialization;
        if (! is_array($progression)) {
            return [];
        }
        $career = NpcCareer::fromArray(is_array($npc->career) ? $npc->career : null);
        $chosenByLevel = [];
        foreach ($granted as $row) {
            if (($row['origin'] ?? '') !== 'specialization') {
                continue;
            }
            $level = (int) ($row['acquired_level'] ?? 0);
            $chosenByLevel[$level] = ($chosenByLevel[$level] ?? 0) + 1;
        }

        $pending = [];
        foreach (NpcCareerRules::SPEC_LEVELS as $level) {
            $offer = $progression['levels'][$level] ?? $progression['levels'][(string) $level] ?? null;
            if (! is_array($offer)) {
                continue;
            }
            $imposed = 0;
            foreach ($offer['capabilities'] ?? [] as $capability) {
                if (($capability['imposed'] ?? false) === true && (int) ($capability['id'] ?? 0) > 0) {
                    $imposed++;
                }
            }
            $allowed = max(0, (int) ($offer['capacity_pick'] ?? 0) - $imposed);
            $chosen = $chosenByLevel[$level] ?? 0;
            if (isset($career->level($level)['trait_id'])) {
                $chosen++;
            }
            $remaining = max(0, $allowed - $chosen);
            $variants = $choiceMap[$level] ?? [];
            $taken = [];
            foreach ($granted as $row) {
                if ((int) ($row['acquired_level'] ?? 0) === $level) {
                    $taken[(int) ($row['id'] ?? 0)] = true;
                }
            }
            $variants = array_values(array_filter(
                $variants,
                static fn (array $variant): bool => ! isset($taken[(int) $variant['id']]),
            ));
            if ($remaining <= 0 || $variants === []) {
                continue;
            }
            for ($index = 0; $index < $remaining; $index++) {
                $pending[] = [
                    'id' => 0,
                    'pending' => true,
                    'pending_index' => $index,
                    'origin' => 'specialization',
                    'origin_label' => 'Spécialisation',
                    'acquired_level' => $level,
                    'kind' => 'granted',
                    'name' => 'À choisir',
                    'variants' => $variants,
                    'capability' => [
                        'id' => 0,
                        'name' => 'À choisir',
                        'image' => null,
                    ],
                ];
            }
        }

        return $pending;
    }

    /**
     * Paliers de spécialisation encore sans aptitude : tuiles « À choisir ».
     *
     * @param  list<array<string, mixed>>  $granted
     * @param  array<int, list<array{id: int, name: string, image: string|null}>>  $choiceMap
     * @return list<array<string, mixed>>
     */
    private function pendingAptitudeSlots(Npc $npc, array $granted, array $choiceMap): array
    {
        $context = $this->applier->context($npc);
        $progression = $context->specialization;
        if (! is_array($progression)) {
            return [];
        }
        $chosenByLevel = [];
        foreach ($granted as $row) {
            if (($row['origin'] ?? '') !== 'specialization') {
                continue;
            }
            $level = (int) ($row['acquired_level'] ?? 0);
            $chosenByLevel[$level] = ($chosenByLevel[$level] ?? 0) + 1;
        }

        $pending = [];
        foreach (NpcCareerRules::SPEC_LEVELS as $level) {
            $offer = $progression['levels'][$level] ?? $progression['levels'][(string) $level] ?? null;
            if (! is_array($offer)) {
                continue;
            }
            $allowed = max(0, (int) ($offer['aptitude_pick'] ?? 0));
            $chosen = $chosenByLevel[$level] ?? 0;
            $remaining = max(0, $allowed - $chosen);
            $variants = $choiceMap[$level] ?? [];
            $taken = [];
            foreach ($granted as $row) {
                if ((int) ($row['acquired_level'] ?? 0) === $level) {
                    $taken[(int) ($row['id'] ?? 0)] = true;
                }
            }
            $variants = array_values(array_filter(
                $variants,
                static fn (array $variant): bool => ! isset($taken[(int) $variant['id']]),
            ));
            if ($remaining <= 0 || $variants === []) {
                continue;
            }
            for ($index = 0; $index < $remaining; $index++) {
                $pending[] = [
                    'id' => 0,
                    'pending' => true,
                    'pending_index' => $index,
                    'origin' => 'specialization',
                    'origin_label' => 'Spécialisation',
                    'acquired_level' => $level,
                    'kind' => 'granted',
                    'name' => 'À choisir',
                    'variants' => $variants,
                    'aptitude' => [
                        'id' => 0,
                        'name' => 'À choisir',
                        'image' => null,
                    ],
                ];
            }
        }

        return $pending;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<int>
     */
    private function idsFromRows(array $rows, string $key): array
    {
        $ids = [];
        foreach ($rows as $row) {
            $id = (int) ($row[$key] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
