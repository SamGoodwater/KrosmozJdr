<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Models\Entity\Language;
use App\Models\Entity\Npc;

/**
 * Slots de langues et de métiers pour la fiche Full, y compris les paliers à venir.
 *
 * @example app(NpcMasterySheet::class)->forNpc($npc, $career, $presented, $level)
 */
final class NpcMasterySheet
{
    public function __construct(
        private readonly NpcCareerApplier $applier,
    ) {}

    /**
     * @param  array<string, mixed>  $presented
     * @return array<string, mixed>
     */
    public function forNpc(Npc $npc, NpcCareer $career, array $presented, int $level): array
    {
        $context = $this->applier->context($npc);
        $languages = $this->languageCatalog();
        $style = $career->style();
        $languageSlots = [];
        $jobSlots = [];

        foreach ($context->classLanguages as $classLanguage) {
            $id = (int) ($classLanguage['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $languageSlots[] = [
                'key' => 'class-'.$id,
                'origin' => 'class',
                'level' => 1,
                'imposed' => true,
                'future' => false,
                'language_id' => $id,
                'name' => (string) ($classLanguage['name'] ?? ''),
                'choices' => [],
            ];
        }

        $specialization = $context->specialization;
        $levels = is_array($specialization['levels'] ?? null) ? $specialization['levels'] : [];
        foreach (NpcCareerRules::SPEC_LEVELS as $specLevel) {
            $offer = $levels[$specLevel] ?? $levels[(string) $specLevel] ?? null;
            if (! is_array($offer)) {
                continue;
            }
            $row = $career->level($specLevel);
            $chosenLanguages = array_values(array_filter(
                array_map('intval', $row['languages'] ?? []),
                static fn (int $id): bool => $id > 0,
            ));
            $languageIndex = 0;
            foreach ($offer['language_slots'] ?? [] as $slot) {
                if (! is_array($slot) || ! NpcCareerRules::offerMatchesStyle($slot['style'] ?? null, $style)) {
                    continue;
                }
                $pickedId = $chosenLanguages[$languageIndex] ?? null;
                $languageIndex++;
                $picked = $pickedId ? $this->languageById($languages, (int) $pickedId) : null;
                $taken = $this->takenLanguageIds($presented, $pickedId ? [(int) $pickedId] : []);
                $choices = ! empty($slot['imposed'])
                    ? []
                    : NpcMasteryOffers::languageChoices($languages, $slot, $taken);
                if (! empty($slot['imposed']) && ($slot['names'][0] ?? '') !== '') {
                    $picked = $this->languageByName($languages, (string) $slot['names'][0]);
                }
                $languageSlots[] = [
                    'key' => 'lang-'.$specLevel.'-'.$languageIndex,
                    'origin' => 'specialization',
                    'level' => $specLevel,
                    'slot' => $languageIndex - 1,
                    'imposed' => (bool) ($slot['imposed'] ?? false),
                    'future' => $specLevel > $level,
                    'language_id' => $picked['id'] ?? null,
                    'name' => $picked['name'] ?? '',
                    'choices' => $choices,
                    'restriction' => (string) ($slot['restriction'] ?? ''),
                ];
            }

            $chosenJobs = array_values(array_map(static fn (mixed $label): string => (string) $label, $row['jobs'] ?? []));
            $jobIndex = 0;
            foreach ($offer['job_slots'] ?? [] as $slot) {
                if (! is_array($slot) || ! NpcCareerRules::offerMatchesStyle($slot['style'] ?? null, $style)) {
                    continue;
                }
                $picked = $chosenJobs[$jobIndex] ?? '';
                $jobIndex++;
                $takenJobs = $this->takenJobs($presented, $picked !== '' ? [$picked] : []);
                $choices = ! empty($slot['imposed'])
                    ? []
                    : NpcMasteryOffers::jobChoices($slot, $takenJobs);
                if (! empty($slot['imposed']) && ($slot['names'][0] ?? '') !== '' && $picked === '') {
                    $picked = (string) $slot['names'][0];
                }
                $jobSlots[] = [
                    'key' => 'job-'.$specLevel.'-'.$jobIndex,
                    'origin' => 'specialization',
                    'level' => $specLevel,
                    'slot' => $jobIndex - 1,
                    'imposed' => (bool) ($slot['imposed'] ?? false),
                    'future' => $specLevel > $level,
                    'name' => $picked,
                    'choices' => $choices,
                ];
            }
        }

        $jobCount = $this->jobCount($presented);

        return [
            'language_slots' => $languageSlots,
            'job_slots' => $jobSlots,
            'job_limit' => NpcCareerRules::JOB_LIMIT,
            'job_count' => $jobCount,
            'jobs_over_limit' => $jobCount > NpcCareerRules::JOB_LIMIT,
        ];
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function languageCatalog(): array
    {
        $out = [];
        foreach (Language::query()->orderBy('name')->get(['id', 'name']) as $language) {
            $out[] = ['id' => (int) $language->id, 'name' => (string) $language->name];
        }

        return $out;
    }

    /**
     * @param  list<array{id: int, name: string}>  $languages
     * @return array{id: int, name: string}|null
     */
    private function languageById(array $languages, int $id): ?array
    {
        foreach ($languages as $language) {
            if ((int) $language['id'] === $id) {
                return $language;
            }
        }

        return null;
    }

    /**
     * @param  list<array{id: int, name: string}>  $languages
     * @return array{id: int, name: string}|null
     */
    private function languageByName(array $languages, string $name): ?array
    {
        foreach ($languages as $language) {
            if (mb_strtolower($language['name']) === mb_strtolower($name)) {
                return $language;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $presented
     * @param  list<int>  $except
     * @return list<int>
     */
    private function takenLanguageIds(array $presented, array $except): array
    {
        $exceptKeys = array_fill_keys($except, true);
        $ids = [];
        foreach ($presented['languages'] ?? [] as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0 && ! isset($exceptKeys[$id])) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $presented
     * @param  list<string>  $except
     * @return list<string>
     */
    private function takenJobs(array $presented, array $except): array
    {
        $exceptKeys = [];
        foreach ($except as $label) {
            $exceptKeys[mb_strtolower($label)] = true;
        }
        $out = [];
        foreach ($presented['extras'] ?? [] as $row) {
            if (($row['type'] ?? '') !== 'job') {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            if ($label !== '' && ! isset($exceptKeys[mb_strtolower($label)])) {
                $out[] = $label;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $presented
     */
    private function jobCount(array $presented): int
    {
        $seen = [];
        foreach ($presented['extras'] ?? [] as $row) {
            if (($row['type'] ?? '') !== 'job') {
                continue;
            }
            $label = mb_strtolower(trim((string) ($row['label'] ?? '')));
            if ($label !== '') {
                $seen[$label] = true;
            }
        }

        return count($seen);
    }
}
