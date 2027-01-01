<?php

declare(strict_types=1);

namespace App\Support\Npc;

use App\Models\Entity\Aptitude;
use App\Models\Entity\Capability;
use App\Models\Entity\Npc;
use App\Models\Entity\Spell;
use App\Models\User;
use App\Services\Entity\EntityLibraryAccessService;
use App\Support\Entity\ItemBonusEntries;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerApplier;
use App\Support\Npc\Career\NpcCareerRules;
use App\Support\Npc\Career\NpcCareerSheet;
use App\Support\Npc\Career\NpcCareerValidator;
use App\Support\Npc\Career\SpecializationProgressionCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Mutations Full du grimoire : tout passe par la carrière, puis la projection.
 *
 * @example app(NpcGrimoireMutator::class)->apply($npc, $request)
 */
final class NpcGrimoireMutator
{
    public function __construct(
        private readonly NpcCareerApplier $applier,
        private readonly SpecializationProgressionCatalog $specializations,
    ) {}

    /**
     * @return string Message de succès.
     */
    public function apply(Npc $npc, Request $request): string
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'in:class_variant,add_spell,remove_spell,capability_choice,capability_pick,add_capability,remove_capability,aptitude_choice,aptitude_pick,add_aptitude,remove_aptitude'],
            'spell_id' => ['nullable', 'integer', 'exists:spells,id'],
            'spell_ids' => ['nullable', 'array', 'max:40'],
            'spell_ids.*' => ['integer', 'exists:spells,id'],
            'capability_id' => ['nullable', 'integer', 'exists:capabilities,id'],
            'capability_ids' => ['nullable', 'array', 'max:40'],
            'capability_ids.*' => ['integer', 'exists:capabilities,id'],
            'from_id' => ['nullable', 'integer', 'exists:capabilities,id'],
            'to_id' => ['nullable', 'integer', 'exists:capabilities,id'],
            'character_level' => ['nullable', 'integer', 'min:1', 'max:20'],
            'slot_index' => ['nullable', 'integer', 'min:1', 'max:3'],
            'acquired_level' => ['nullable', 'integer', 'min:1', 'max:20'],
            'aptitude_id' => ['nullable', 'integer', 'exists:aptitudes,id'],
            'aptitude_ids' => ['nullable', 'array', 'max:40'],
            'aptitude_ids.*' => ['integer', 'exists:aptitudes,id'],
            'aptitude_from_id' => ['nullable', 'integer', 'exists:aptitudes,id'],
            'aptitude_to_id' => ['nullable', 'integer', 'exists:aptitudes,id'],
        ]);

        $npc->loadMissing(['creature.items', 'creature.spells', 'breed.spells', 'breed.capabilities', 'specialization.capabilities', 'specialization.aptitudes', 'spells']);
        $viewer = $request->user();
        $career = NpcCareer::fromArray(is_array($npc->career) ? $npc->career : null);
        $level = max(1, min(20, (int) ($npc->creature?->level ?? 1)));
        $action = (string) $validated['action'];
        $addedCount = 1;

        if ($action === 'add_spell') {
            [$career, $addedCount] = $this->addExtraSpells($npc, $career, $validated, $viewer, $level);
        } elseif ($action === 'add_capability') {
            [$career, $addedCount] = $this->addExtraCapabilities($npc, $career, $validated, $viewer, $level);
        } elseif ($action === 'add_aptitude') {
            [$career, $addedCount] = $this->addExtraAptitudes($npc, $career, $validated, $viewer, $level);
        } else {
            $career = match ($action) {
                'class_variant' => $this->changeClassVariant($npc, $career, $validated, $viewer),
                'remove_spell' => $this->removeExtraSpell($career, $validated),
                'capability_choice' => $this->changeCapabilityChoice($career, $validated, $viewer),
                'capability_pick' => $this->pickCapabilityChoice($npc, $career, $validated, $viewer),
                'remove_capability' => $this->removeExtraCapability($career, $validated),
                'aptitude_choice' => $this->changeAptitudeChoice($career, $validated, $viewer),
                'aptitude_pick' => $this->pickAptitudeChoice($npc, $career, $validated, $viewer),
                'remove_aptitude' => $this->removeExtraAptitude($career, $validated),
                default => throw ValidationException::withMessages(['action' => 'Action de grimoire inconnue.']),
            };
        }

        $progression = $this->specializations->forSpecialization($npc->specialization);
        NpcCareerValidator::validate(
            $career,
            $npc->breed_id !== null ? (int) $npc->breed_id : null,
            $progression,
        );
        $npc->career = $career->toArray();
        $npc->save();
        $this->applier->apply($npc->fresh(['creature', 'breed.capabilities', 'specialization.capabilities', 'specialization.aptitudes']));

        return match ($action) {
            'class_variant' => 'Variante de sort mise à jour.',
            'add_spell' => $addedCount > 1 ? 'Sorts ajoutés.' : 'Sort ajouté.',
            'remove_spell' => 'Sort retiré.',
            'capability_choice' => 'Capacité mise à jour.',
            'capability_pick' => 'Capacité choisie.',
            'aptitude_choice' => 'Aptitude mise à jour.',
            'aptitude_pick' => 'Aptitude choisie.',
            'add_capability' => $addedCount > 1 ? 'Capacités ajoutées.' : 'Capacité ajoutée.',
            'remove_capability' => 'Capacité retirée.',
            'add_aptitude' => $addedCount > 1 ? 'Aptitudes ajoutées.' : 'Aptitude ajoutée.',
            'remove_aptitude' => 'Aptitude retirée.',
            default => 'Grimoire mis à jour.',
        };
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function changeClassVariant(Npc $npc, NpcCareer $career, array $validated, ?User $viewer): NpcCareer
    {
        $spellId = (int) ($validated['spell_id'] ?? 0);
        $characterLevel = (int) ($validated['character_level'] ?? 0);
        $slotIndex = (int) ($validated['slot_index'] ?? 0);
        if ($spellId <= 0 || $characterLevel <= 0 || $slotIndex <= 0) {
            throw ValidationException::withMessages(['spell_id' => 'Emplacement de sort incomplet.']);
        }
        $this->assertVisibleSpell($spellId, $viewer);
        $career = $this->seedClassSpellsIfEmpty($npc, $career);

        return $career->withClassSpellSlot($characterLevel, $slotIndex, $spellId);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: NpcCareer, 1: int}
     */
    private function addExtraSpells(Npc $npc, NpcCareer $career, array $validated, ?User $viewer, int $level): array
    {
        $spellIds = $this->idsFromValidated($validated, 'spell_id', 'spell_ids');
        if ($spellIds === []) {
            throw ValidationException::withMessages(['spell_id' => 'Sort manquant.']);
        }
        app(EntityLibraryAccessService::class)
            ->assertPublicParentMayLink($npc, 'spells', $spellIds, $viewer);

        $added = 0;
        foreach ($spellIds as $spellId) {
            $this->assertVisibleSpell($spellId, $viewer);
            if ($this->alreadyHasSpell($npc, $career, $spellId)) {
                if (count($spellIds) === 1) {
                    throw ValidationException::withMessages(['spell_id' => 'Ce sort est déjà dans le grimoire.']);
                }

                continue;
            }
            $career = $career->withAddition($level, ['type' => 'creature_spell', 'spell_id' => $spellId]);
            $added++;
        }
        if ($added === 0) {
            throw ValidationException::withMessages(['spell_ids' => 'Ces sorts sont déjà dans le grimoire.']);
        }

        return [$career, $added];
    }

    private function alreadyHasSpell(Npc $npc, NpcCareer $career, int $spellId): bool
    {
        return $this->careerHasSpell($career, $spellId)
            || $npc->spells->contains('id', $spellId)
            || ($npc->creature?->spells->contains('id', $spellId) ?? false)
            || isset($this->itemGrantedIds($npc, ItemBonusEntries::TYPE_SPELL)[$spellId]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function removeExtraSpell(NpcCareer $career, array $validated): NpcCareer
    {
        $spellId = (int) ($validated['spell_id'] ?? 0);
        if ($spellId <= 0) {
            throw ValidationException::withMessages(['spell_id' => 'Sort manquant.']);
        }

        return $career->withoutAddition('creature_spell', $spellId)->withoutAddition('spell', $spellId);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function changeCapabilityChoice(NpcCareer $career, array $validated, ?User $viewer): NpcCareer
    {
        $fromId = (int) ($validated['from_id'] ?? 0);
        $toId = (int) ($validated['to_id'] ?? 0);
        $level = (int) ($validated['acquired_level'] ?? 0);
        if ($fromId <= 0 || $toId <= 0 || ! NpcCareerRules::isSpecLevel($level)) {
            throw ValidationException::withMessages(['capability_id' => 'Choix de capacité incomplet.']);
        }
        $this->assertVisibleCapability($toId, $viewer);

        return $career->withReplacedSpecializationCapability($level, $fromId, $toId);
    }

    /**
     * Enregistre un choix de palier encore vide, y compris avant le niveau.
     *
     * @param  array<string, mixed>  $validated
     */
    private function pickCapabilityChoice(Npc $npc, NpcCareer $career, array $validated, ?User $viewer): NpcCareer
    {
        $toId = (int) ($validated['to_id'] ?? $validated['capability_id'] ?? 0);
        $level = (int) ($validated['acquired_level'] ?? 0);
        if ($toId <= 0 || ! NpcCareerRules::isSpecLevel($level)) {
            throw ValidationException::withMessages(['capability_id' => 'Choix de capacité incomplet.']);
        }
        $this->assertVisibleCapability($toId, $viewer);
        if ($this->careerHasCapability($career, $toId)) {
            throw ValidationException::withMessages(['capability_id' => 'Cette capacité est déjà sur la fiche.']);
        }

        $progression = $this->specializations->forSpecialization($npc->specialization);
        $offer = is_array($progression) ? ($progression['levels'][$level] ?? $progression['levels'][(string) $level] ?? null) : null;
        if (! is_array($offer)) {
            throw ValidationException::withMessages(['capability_id' => 'Ce palier n’a pas de menu.']);
        }
        $style = $career->style();
        $allowed = false;
        foreach ($offer['capabilities'] ?? [] as $capability) {
            if ((int) ($capability['id'] ?? 0) !== $toId) {
                continue;
            }
            if (($capability['imposed'] ?? false) === true) {
                break;
            }
            if (! NpcCareerRules::offerMatchesStyle($capability['style'] ?? null, $style)) {
                break;
            }
            $allowed = true;
            break;
        }
        if (! $allowed) {
            throw ValidationException::withMessages(['capability_id' => 'Cette capacité n’est pas dans le menu du palier.']);
        }

        return $career->withSpecializationCapability($level, $toId);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function changeAptitudeChoice(NpcCareer $career, array $validated, ?User $viewer): NpcCareer
    {
        $fromId = (int) ($validated['aptitude_from_id'] ?? 0);
        $toId = (int) ($validated['aptitude_to_id'] ?? 0);
        $level = (int) ($validated['acquired_level'] ?? 0);
        if ($fromId <= 0 || $toId <= 0 || ! NpcCareerRules::isSpecLevel($level)) {
            throw ValidationException::withMessages(['aptitude_id' => 'Choix d’aptitude incomplet.']);
        }
        $this->assertVisibleAptitude($toId, $viewer);

        return $career->withReplacedSpecializationAptitude($level, $fromId, $toId);
    }

    /**
     * Enregistre un choix d’aptitude encore vide, y compris avant le niveau.
     *
     * @param  array<string, mixed>  $validated
     */
    private function pickAptitudeChoice(Npc $npc, NpcCareer $career, array $validated, ?User $viewer): NpcCareer
    {
        $toId = (int) ($validated['aptitude_to_id'] ?? $validated['aptitude_id'] ?? 0);
        $level = (int) ($validated['acquired_level'] ?? 0);
        if ($toId <= 0 || ! NpcCareerRules::isSpecLevel($level)) {
            throw ValidationException::withMessages(['aptitude_id' => 'Choix d’aptitude incomplet.']);
        }
        $this->assertVisibleAptitude($toId, $viewer);
        if ($this->careerHasAptitude($career, $toId)) {
            throw ValidationException::withMessages(['aptitude_id' => 'Cette aptitude est déjà sur la fiche.']);
        }

        $progression = $this->specializations->forSpecialization($npc->specialization);
        $offer = is_array($progression) ? ($progression['levels'][$level] ?? $progression['levels'][(string) $level] ?? null) : null;
        if (! is_array($offer)) {
            throw ValidationException::withMessages(['aptitude_id' => 'Ce palier n’a pas de menu.']);
        }
        $style = $career->style();
        $allowed = false;
        foreach ($offer['aptitudes'] ?? [] as $aptitude) {
            if ((int) ($aptitude['id'] ?? 0) !== $toId) {
                continue;
            }
            if (! NpcCareerRules::offerMatchesStyle($aptitude['style'] ?? null, $style)) {
                break;
            }
            $allowed = true;
            break;
        }
        if (! $allowed) {
            throw ValidationException::withMessages(['aptitude_id' => 'Cette aptitude n’est pas dans le menu du palier.']);
        }

        return $career->withSpecializationAptitude($level, $toId);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: NpcCareer, 1: int}
     */
    private function addExtraCapabilities(Npc $npc, NpcCareer $career, array $validated, ?User $viewer, int $level): array
    {
        $capabilityIds = $this->idsFromValidated($validated, 'capability_id', 'capability_ids');
        if ($capabilityIds === []) {
            throw ValidationException::withMessages(['capability_id' => 'Capacité manquante.']);
        }
        app(EntityLibraryAccessService::class)
            ->assertPublicParentMayLink($npc, 'capabilities', $capabilityIds, $viewer);

        $granted = $this->grantedCapabilityIds($npc, $viewer);
        $itemGranted = $this->itemGrantedIds($npc, ItemBonusEntries::TYPE_CAPABILITY);
        $added = 0;
        foreach ($capabilityIds as $capabilityId) {
            $this->assertVisibleCapability($capabilityId, $viewer);
            if (
                $this->careerHasCapability($career, $capabilityId)
                || ($granted[$capabilityId] ?? false)
                || isset($itemGranted[$capabilityId])
            ) {
                if (count($capabilityIds) === 1) {
                    throw ValidationException::withMessages(['capability_id' => 'Cette capacité est déjà sur la fiche.']);
                }

                continue;
            }
            $career = $career->withAddition($level, ['type' => 'capability', 'id' => $capabilityId]);
            $added++;
        }
        if ($added === 0) {
            throw ValidationException::withMessages(['capability_ids' => 'Ces capacités sont déjà sur la fiche.']);
        }

        return [$career, $added];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: NpcCareer, 1: int}
     */
    private function addExtraAptitudes(Npc $npc, NpcCareer $career, array $validated, ?User $viewer, int $level): array
    {
        $aptitudeIds = $this->idsFromValidated($validated, 'aptitude_id', 'aptitude_ids');
        if ($aptitudeIds === []) {
            throw ValidationException::withMessages(['aptitude_id' => 'Aptitude manquante.']);
        }

        $granted = $this->grantedAptitudeIds($npc, $viewer);
        $added = 0;
        foreach ($aptitudeIds as $aptitudeId) {
            $this->assertVisibleAptitude($aptitudeId, $viewer);
            if ($this->careerHasAptitude($career, $aptitudeId) || ($granted[$aptitudeId] ?? false)) {
                if (count($aptitudeIds) === 1) {
                    throw ValidationException::withMessages(['aptitude_id' => 'Cette aptitude est déjà sur la fiche.']);
                }

                continue;
            }
            $career = $career->withAddition($level, ['type' => 'aptitude', 'id' => $aptitudeId]);
            $added++;
        }
        if ($added === 0) {
            throw ValidationException::withMessages(['aptitude_ids' => 'Ces aptitudes sont déjà sur la fiche.']);
        }

        return [$career, $added];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function removeExtraAptitude(NpcCareer $career, array $validated): NpcCareer
    {
        $aptitudeId = (int) ($validated['aptitude_id'] ?? 0);
        if ($aptitudeId <= 0) {
            throw ValidationException::withMessages(['aptitude_id' => 'Aptitude manquante.']);
        }

        return $career->withoutAddition('aptitude', $aptitudeId);
    }

    /**
     * @return array<int, true>
     */
    private function grantedAptitudeIds(Npc $npc, ?User $viewer): array
    {
        $sheet = app(NpcCareerSheet::class)->forNpc(
            $npc,
            $viewer,
            $viewer?->can('update', $npc) === true,
        );
        $ids = [];
        foreach ($sheet['presented']['aptitudes'] ?? [] as $row) {
            if (($row['removed_at'] ?? null) !== null) {
                continue;
            }
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $ids[$id] = true;
            }
        }

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return list<int>
     */
    private function idsFromValidated(array $validated, string $singleKey, string $listKey): array
    {
        $ids = [];
        $single = (int) ($validated[$singleKey] ?? 0);
        if ($single > 0) {
            $ids[$single] = true;
        }
        foreach ($validated[$listKey] ?? [] as $id) {
            $value = (int) $id;
            if ($value > 0) {
                $ids[$value] = true;
            }
        }

        return array_map('intval', array_keys($ids));
    }

    /**
     * @return array<int, true>
     */
    private function itemGrantedIds(Npc $npc, string $type): array
    {
        $ids = [];
        foreach ($npc->creature?->items ?? [] as $item) {
            if (! (bool) ($item->pivot->equipped ?? false)) {
                continue;
            }
            foreach (ItemBonusEntries::normalize($item->bonus_entries) as $entry) {
                if (($entry['type'] ?? '') !== $type) {
                    continue;
                }
                $entityId = (int) ($entry['entity_id'] ?? 0);
                if ($entityId > 0) {
                    $ids[$entityId] = true;
                }
            }
        }

        return $ids;
    }

    /**
     * @return array<int, true>
     */
    private function grantedCapabilityIds(Npc $npc, ?User $viewer): array
    {
        $sheet = app(NpcCareerSheet::class)->forNpc(
            $npc,
            $viewer,
            $viewer?->can('update', $npc) === true,
        );
        $ids = [];
        foreach ($sheet['presented']['capabilities'] ?? [] as $row) {
            if (($row['removed_at'] ?? null) !== null) {
                continue;
            }
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $ids[$id] = true;
            }
        }

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function removeExtraCapability(NpcCareer $career, array $validated): NpcCareer
    {
        $capabilityId = (int) ($validated['capability_id'] ?? 0);
        if ($capabilityId <= 0) {
            throw ValidationException::withMessages(['capability_id' => 'Capacité manquante.']);
        }

        return $career->withoutAddition('capability', $capabilityId);
    }

    /**
     * Si la carrière n’a encore aucun sort de classe, reprend les emplacements déjà projetés.
     */
    private function seedClassSpellsIfEmpty(Npc $npc, NpcCareer $career): NpcCareer
    {
        foreach ($career->levels() as $row) {
            if (($row['spells'] ?? []) !== []) {
                return $career;
            }
        }
        $slots = [];
        foreach ($npc->spells as $spell) {
            $level = (int) ($spell->pivot->character_level ?? 0);
            $slot = (int) ($spell->pivot->slot_index ?? 0);
            if ($level <= 0 || $slot <= 0) {
                continue;
            }
            $slots[] = [
                'spell_id' => (int) $spell->id,
                'character_level' => $level,
                'slot_index' => $slot,
            ];
        }
        if ($slots === []) {
            return $career;
        }

        return $career->withClassSpellSlots($slots);
    }

    private function careerHasSpell(NpcCareer $career, int $spellId): bool
    {
        foreach ($career->levels() as $row) {
            foreach ($row['spells'] ?? [] as $spell) {
                if ((int) ($spell['spell_id'] ?? 0) === $spellId) {
                    return true;
                }
            }
            foreach ($row['additions'] ?? [] as $addition) {
                $type = (string) ($addition['type'] ?? '');
                if (in_array($type, ['spell', 'creature_spell'], true) && (int) ($addition['spell_id'] ?? 0) === $spellId) {
                    return true;
                }
            }
        }

        return false;
    }

    private function careerHasAptitude(NpcCareer $career, int $aptitudeId): bool
    {
        foreach ($career->levels() as $row) {
            foreach ($row['aptitudes'] ?? [] as $id) {
                if ((int) $id === $aptitudeId) {
                    return true;
                }
            }
            foreach ($row['additions'] ?? [] as $addition) {
                if (($addition['type'] ?? '') === 'aptitude' && (int) ($addition['id'] ?? 0) === $aptitudeId) {
                    return true;
                }
            }
        }

        return false;
    }

    private function careerHasCapability(NpcCareer $career, int $capabilityId): bool
    {
        foreach ($career->levels() as $row) {
            foreach ($row['capabilities'] ?? [] as $id) {
                if ((int) $id === $capabilityId) {
                    return true;
                }
            }
            foreach ($row['additions'] ?? [] as $addition) {
                if (($addition['type'] ?? '') === 'capability' && (int) ($addition['id'] ?? 0) === $capabilityId) {
                    return true;
                }
            }
        }

        return false;
    }

    private function assertVisibleSpell(int $spellId, ?User $viewer): void
    {
        $exists = Spell::query()->visibleToUser($viewer)->whereKey($spellId)->exists();
        if (! $exists) {
            abort(403, 'Ce sort n’est pas visible.');
        }
    }

    private function assertVisibleCapability(int $capabilityId, ?User $viewer): void
    {
        $exists = Capability::query()->visibleToUser($viewer)->whereKey($capabilityId)->exists();
        if (! $exists) {
            abort(403, 'Cette capacité n’est pas visible.');
        }
    }

    private function assertVisibleAptitude(int $aptitudeId, ?User $viewer): void
    {
        $exists = Aptitude::query()->visibleToUser($viewer)->whereKey($aptitudeId)->exists();
        if (! $exists) {
            abort(403, 'Cette aptitude n’est pas visible.');
        }
    }
}
