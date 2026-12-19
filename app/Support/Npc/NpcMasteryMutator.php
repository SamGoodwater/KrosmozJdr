<?php

declare(strict_types=1);

namespace App\Support\Npc;

use App\Models\Entity\CreatureTrait;
use App\Models\Entity\Npc;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerApplier;
use App\Support\Npc\Career\NpcCareerResolver;
use App\Support\Npc\Career\NpcCareerValidator;
use App\Support\Npc\Career\NpcMasterySheet;
use App\Support\Npc\Career\SpecializationProgressionCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Mutations Full des maîtrises : slots de palier, ajouts libres, retraits.
 *
 * @example app(NpcMasteryMutator::class)->apply($npc, $request)
 */
final class NpcMasteryMutator
{
    public function __construct(
        private readonly NpcCareerApplier $applier,
        private readonly SpecializationProgressionCatalog $specializations,
        private readonly NpcMasterySheet $sheet,
    ) {}

    /**
     * @return string Message de succès.
     */
    public function apply(Npc $npc, Request $request): string
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'in:pick_language,pick_job,add_language,add_trait,add_extra,remove_language,remove_trait,remove_extra'],
            'level' => ['nullable', 'integer', 'min:1', 'max:20'],
            'slot' => ['nullable', 'integer', 'min:0', 'max:8'],
            'language_id' => ['nullable', 'integer', 'exists:languages,id'],
            'language_ids' => ['nullable', 'array', 'max:20'],
            'language_ids.*' => ['integer', 'exists:languages,id'],
            'trait_id' => ['nullable', 'integer', 'exists:creature_traits,id'],
            'trait_ids' => ['nullable', 'array', 'max:20'],
            'trait_ids.*' => ['integer', 'exists:creature_traits,id'],
            'type' => ['nullable', 'string', 'in:tool,instrument,game,job,custom'],
            'label' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string', 'max:40'],
        ]);

        $npc->loadMissing(['creature', 'breed.capabilities', 'breed.languages', 'specialization.capabilities', 'specialization.aptitudes']);
        if (! is_array($npc->career)) {
            $npc->career = NpcCareer::empty()->toArray();
        }
        $career = NpcCareer::fromArray($npc->career);
        $level = max(1, min(20, (int) ($npc->creature?->level ?? 1)));
        $action = (string) $validated['action'];

        $career = match ($action) {
            'pick_language' => $this->pickLanguage($npc, $career, $validated, $level),
            'pick_job' => $this->pickJob($npc, $career, $validated, $level),
            'add_language' => $this->addLanguages($career, $validated, $level),
            'add_trait' => $this->addTraits($career, $validated, $level),
            'add_extra' => $this->addExtra($career, $validated, $level),
            'remove_language' => $this->removeLanguage($career, $validated),
            'remove_trait' => $career->withoutAddition('trait', (int) ($validated['trait_id'] ?? 0)),
            'remove_extra' => $career->withoutLabeledAddition(
                (string) ($validated['type'] ?? ''),
                (string) ($validated['label'] ?? ''),
                (string) ($validated['category'] ?? ''),
            ),
            default => throw ValidationException::withMessages(['action' => 'Action de maîtrise inconnue.']),
        };

        $progression = $this->specializations->forSpecialization($npc->specialization);
        NpcCareerValidator::validate(
            $career,
            $npc->breed_id !== null ? (int) $npc->breed_id : null,
            $progression,
        );
        $npc->career = $career->toArray();
        $npc->save();
        $this->applier->apply($npc->fresh(['creature', 'breed.capabilities', 'breed.languages', 'specialization.capabilities', 'specialization.aptitudes']));

        return match ($action) {
            'pick_language' => 'Langue choisie.',
            'pick_job' => 'Métier choisi.',
            'add_language' => 'Langue ajoutée.',
            'add_trait' => 'Trait ajouté.',
            'add_extra' => 'Maîtrise ajoutée.',
            'remove_language' => 'Langue retirée.',
            'remove_trait' => 'Trait retiré.',
            'remove_extra' => 'Maîtrise retirée.',
            default => 'Maîtrises mises à jour.',
        };
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function pickLanguage(Npc $npc, NpcCareer $career, array $validated, int $creatureLevel): NpcCareer
    {
        $level = (int) ($validated['level'] ?? 0);
        $slot = (int) ($validated['slot'] ?? 0);
        $languageId = (int) ($validated['language_id'] ?? 0);
        if ($level <= 0 || $languageId <= 0) {
            throw ValidationException::withMessages(['language_id' => 'Choix de langue incomplet.']);
        }
        $presented = $this->applierContextPresent($npc, $career);
        $sheet = $this->sheet->forNpc($npc, $career, $presented, $creatureLevel);
        $target = null;
        foreach ($sheet['language_slots'] as $row) {
            if (($row['origin'] ?? '') === 'specialization' && (int) ($row['level'] ?? 0) === $level && (int) ($row['slot'] ?? -1) === $slot) {
                $target = $row;
                break;
            }
        }
        if ($target === null || ($target['imposed'] ?? false)) {
            throw ValidationException::withMessages(['slot' => 'Ce slot de langue ne se choisit pas.']);
        }
        $allowed = array_column($target['choices'] ?? [], 'id');
        if (! in_array($languageId, $allowed, true) && (int) ($target['language_id'] ?? 0) !== $languageId) {
            throw ValidationException::withMessages(['language_id' => 'Cette langue n’est pas proposée pour ce slot.']);
        }
        $ids = array_values(array_filter(
            array_map('intval', $career->level($level)['languages'] ?? []),
            static fn (int $id): bool => $id > 0,
        ));
        if (array_key_exists($slot, $ids)) {
            $ids[$slot] = $languageId;
        } else {
            $ids[] = $languageId;
        }
        $ids = array_values(array_unique($ids));

        return $career->withLevelIds($level, 'languages', $ids);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function pickJob(Npc $npc, NpcCareer $career, array $validated, int $creatureLevel): NpcCareer
    {
        $level = (int) ($validated['level'] ?? 0);
        $slot = (int) ($validated['slot'] ?? 0);
        $label = trim((string) ($validated['label'] ?? ''));
        if ($level <= 0 || $label === '') {
            throw ValidationException::withMessages(['label' => 'Choix de métier incomplet.']);
        }
        $presented = $this->applierContextPresent($npc, $career);
        $sheet = $this->sheet->forNpc($npc, $career, $presented, $creatureLevel);
        $target = null;
        foreach ($sheet['job_slots'] as $row) {
            if ((int) ($row['level'] ?? 0) === $level && (int) ($row['slot'] ?? -1) === $slot) {
                $target = $row;
                break;
            }
        }
        if ($target === null || ($target['imposed'] ?? false)) {
            throw ValidationException::withMessages(['slot' => 'Ce slot de métier ne se choisit pas.']);
        }
        $allowed = $target['choices'] ?? [];
        if (! in_array($label, $allowed, true) && (string) ($target['name'] ?? '') !== $label) {
            throw ValidationException::withMessages(['label' => 'Ce métier n’est pas proposé pour ce slot.']);
        }
        $labels = array_values(array_filter(
            array_map(static fn (mixed $item): string => trim((string) $item), $career->level($level)['jobs'] ?? []),
            static fn (string $item): bool => $item !== '',
        ));
        if (array_key_exists($slot, $labels)) {
            $labels[$slot] = $label;
        } else {
            $labels[] = $label;
        }
        $labels = array_values(array_unique($labels));

        return $career->withLevelLabels($level, 'jobs', $labels);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function addLanguages(NpcCareer $career, array $validated, int $level): NpcCareer
    {
        $ids = $validated['language_ids'] ?? [];
        if ($ids === [] && isset($validated['language_id'])) {
            $ids = [(int) $validated['language_id']];
        }
        foreach ($ids as $id) {
            $career = $career->withAddition($level, ['type' => 'language', 'id' => (int) $id]);
        }

        return $career;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function addTraits(NpcCareer $career, array $validated, int $level): NpcCareer
    {
        $ids = $validated['trait_ids'] ?? [];
        if ($ids === [] && isset($validated['trait_id'])) {
            $ids = [(int) $validated['trait_id']];
        }
        foreach ($ids as $id) {
            if (! CreatureTrait::query()->whereKey((int) $id)->exists()) {
                throw ValidationException::withMessages(['trait_id' => 'Trait introuvable.']);
            }
            $career = $career->withAddition($level, ['type' => 'trait', 'id' => (int) $id]);
        }

        return $career;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function addExtra(NpcCareer $career, array $validated, int $level): NpcCareer
    {
        $type = (string) ($validated['type'] ?? '');
        $label = trim((string) ($validated['label'] ?? ''));
        $category = trim((string) ($validated['category'] ?? ''));
        if ($type === '' || $label === '') {
            throw ValidationException::withMessages(['label' => 'Indique le nom de la maîtrise.']);
        }
        $addition = ['type' => $type, 'label' => $label];
        if ($type === 'custom') {
            if ($category === '') {
                throw ValidationException::withMessages(['category' => 'Indique la catégorie.']);
            }
            $addition['category'] = $category;
        }

        return $career->withAddition($level, $addition);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function removeLanguage(NpcCareer $career, array $validated): NpcCareer
    {
        $id = (int) ($validated['language_id'] ?? 0);
        $career = $career->withoutAddition('language', $id);
        foreach ($career->levels() as $level => $row) {
            $kept = array_values(array_filter(
                array_map('intval', $row['languages'] ?? []),
                static fn (int $languageId): bool => $languageId !== $id,
            ));
            $career = $career->withLevelIds((int) $level, 'languages', $kept);
        }

        return $career;
    }

    /**
     * @return array<string, mixed>
     */
    private function applierContextPresent(Npc $npc, NpcCareer $career): array
    {
        return app(NpcCareerResolver::class)->present($career, $this->applier->context($npc));
    }
}
