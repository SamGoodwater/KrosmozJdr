<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

/**
 * Tire les slots de langues et de métiers depuis le texte d’un palier.
 *
 * Un slot imposé n’offre pas de choix. Un slot restreint ne liste que les langues
 * ou métiers nommés, ou ceux dont l’étiquette correspond (ancienne, vivante…).
 *
 * @example NpcMasteryOffers::languageSlots(1, $masteries, $styleMasteries, true)
 */
final class NpcMasteryOffers
{
    /**
     * @param  array<string, mixed>  $masteries
     * @param  array<string, mixed>  $styleMasteries
     * @return list<array{style: string|null, imposed: bool, restriction: string, names: list<string>}>
     */
    public static function languageSlots(int $level, array $masteries, array $styleMasteries, bool $languagesOpen): array
    {
        $slots = [];
        $commonText = self::languageBlob($masteries);
        $commonCount = self::languageCount($commonText, $languagesOpen, $level);
        $commonNames = self::namedLanguages($commonText);
        $imposedCommon = self::imposedLanguage($commonText);
        for ($i = 0; $i < $commonCount; $i++) {
            $slots[] = [
                'style' => null,
                'imposed' => $imposedCommon !== null && $commonCount === 1,
                'restriction' => self::languageRestriction($commonText),
                'names' => $imposedCommon !== null ? [$imposedCommon] : $commonNames,
            ];
        }

        foreach ($styleMasteries as $slug => $block) {
            if (! is_string($slug) || ! is_array($block)) {
                continue;
            }
            $text = self::languageBlob($block);
            if ($text === '') {
                continue;
            }
            $count = max(1, self::languageCount($text, true, $level));
            $names = self::namedLanguages($text);
            $imposed = self::imposedLanguage($text);
            for ($i = 0; $i < $count; $i++) {
                $slots[] = [
                    'style' => $slug,
                    'imposed' => $imposed !== null && $count === 1,
                    'restriction' => self::languageRestriction($text),
                    'names' => $imposed !== null ? [$imposed] : $names,
                ];
            }
        }

        return $slots;
    }

    /**
     * @param  array<string, mixed>  $masteries
     * @param  array<string, mixed>  $styleMasteries
     * @param  list<string>  $jobPool
     * @param  array<string, list<string>>  $styleJobs
     * @return list<array{style: string|null, imposed: bool, names: list<string>}>
     */
    public static function jobSlots(
        array $masteries,
        array $styleMasteries,
        bool $jobsOpen,
        array $jobPool,
        array $styleJobs,
    ): array {
        $slots = [];
        $jobsText = (string) ($masteries['Métiers'] ?? $masteries['Métier'] ?? $masteries['Points'] ?? '');
        $count = self::jobCount($jobsText, $jobsOpen);
        $names = $jobPool !== [] ? $jobPool : self::namedJobs($jobsText);
        for ($i = 0; $i < $count; $i++) {
            $slots[] = [
                'style' => null,
                'imposed' => count($names) === 1,
                'names' => $names,
            ];
        }

        foreach ($styleMasteries as $slug => $block) {
            if (! is_string($slug) || ! is_array($block)) {
                continue;
            }
            $text = (string) ($block['Métiers'] ?? $block['Métier'] ?? '');
            if ($text === '' && ($styleJobs[$slug] ?? []) === []) {
                continue;
            }
            if ($text !== '' && str_contains(mb_strtolower($text), 'pas de métier')) {
                continue;
            }
            $styleNames = $styleJobs[$slug] ?? self::namedJobs($text);
            if ($styleNames === [] && $text === '') {
                continue;
            }
            $styleCount = max(1, self::jobCount($text, $text !== '' || $styleNames !== []));
            for ($i = 0; $i < $styleCount; $i++) {
                $slots[] = [
                    'style' => $slug,
                    'imposed' => count($styleNames) === 1,
                    'names' => $styleNames,
                ];
            }
        }

        return $slots;
    }

    /**
     * @param  list<array{id: int, name: string}>  $languages
     * @param  array{imposed?: bool, restriction?: string, names?: list<string>}  $slot
     * @param  list<int>  $takenIds
     * @return list<array{id: int, name: string}>
     */
    public static function languageChoices(array $languages, array $slot, array $takenIds = []): array
    {
        $taken = array_fill_keys($takenIds, true);
        $names = array_map(static fn (string $name): string => mb_strtolower($name), $slot['names'] ?? []);
        $restriction = (string) ($slot['restriction'] ?? '');
        $out = [];
        foreach ($languages as $language) {
            $id = (int) ($language['id'] ?? 0);
            $name = trim((string) ($language['name'] ?? ''));
            if ($id <= 0 || $name === '' || isset($taken[$id])) {
                continue;
            }
            if (mb_strtolower($name) === 'commun') {
                continue;
            }
            if ($names !== [] && ! in_array(mb_strtolower($name), $names, true)) {
                continue;
            }
            if ($names === [] && $restriction !== '' && ! self::languageMatchesRestriction($name, $restriction)) {
                continue;
            }
            $out[] = ['id' => $id, 'name' => $name];
        }

        return $out;
    }

    /**
     * @param  array{names?: list<string>}  $slot
     * @param  list<string>  $taken
     * @return list<string>
     */
    public static function jobChoices(array $slot, array $taken = []): array
    {
        $pool = $slot['names'] ?? [];
        if ($pool === []) {
            $pool = NpcCareerRules::JOB_NAMES;
        }
        $takenKeys = [];
        foreach ($taken as $label) {
            $takenKeys[mb_strtolower(trim($label))] = true;
        }
        $out = [];
        foreach ($pool as $name) {
            $label = trim((string) $name);
            if ($label === '' || isset($takenKeys[mb_strtolower($label)])) {
                continue;
            }
            $out[] = $label;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private static function languageBlob(array $block): string
    {
        $parts = [];
        foreach (['Langues', 'Langue', 'Langues et jeux'] as $key) {
            $text = trim((string) ($block[$key] ?? ''));
            if ($text !== '') {
                $parts[] = $text;
            }
        }

        return implode(' ', $parts);
    }

    private static function languageCount(string $text, bool $open, int $level): int
    {
        if ($text === '') {
            return $open && $level === 1 ? 2 : 0;
        }
        $normalized = mb_strtolower($text);
        if (str_contains($normalized, 'pas de langue')) {
            return 0;
        }
        if (preg_match('/jusqu[’\']à deux/u', $normalized) || preg_match('/deux autres langues/u', $normalized) || preg_match('/une ou deux/u', $normalized)) {
            return 2;
        }
        if (str_contains($normalized, 'langue')) {
            if ($level === 1 && $open && ! str_contains($normalized, 'une langue') && ! str_contains($normalized, 'une autre') && ! str_contains($normalized, 'autres langues')) {
                return str_contains($normalized, 'deux') ? 2 : 1;
            }

            return 1;
        }

        return 0;
    }

    private static function jobCount(string $text, bool $open): int
    {
        if (! $open) {
            return 0;
        }
        $normalized = mb_strtolower($text);
        if (str_contains($normalized, 'pas de métier')) {
            return 0;
        }
        if (preg_match('/jusqu[’\']à deux métiers/u', $normalized) || str_contains($normalized, 'deux métiers')) {
            return 2;
        }

        return 1;
    }

    /**
     * @return list<string>
     */
    private static function namedLanguages(string $text): array
    {
        $found = [];
        foreach (array_keys(NpcCareerRules::LANGUAGE_TAGS) as $name) {
            if (mb_strtolower($name) === 'commun') {
                continue;
            }
            if (mb_stripos($text, $name) !== false) {
                $found[] = $name;
            }
        }
        if (mb_stripos($text, 'sylvestre') !== false && ! in_array('Sylvestre', $found, true)) {
            $found[] = 'Sylvestre';
        }

        return $found;
    }

    private static function imposedLanguage(string $text): ?string
    {
        $normalized = mb_strtolower($text);
        $names = self::namedLanguages($text);
        if (count($names) !== 1) {
            return null;
        }
        if (str_contains($normalized, 'tu parles') || str_contains($normalized, 'tu maîtrises') || str_contains($normalized, 'tu maitrises')) {
            return $names[0];
        }

        return null;
    }

    private static function languageRestriction(string $text): string
    {
        $normalized = mb_strtolower($text);
        $ancienne = str_contains($normalized, 'ancienne') || str_contains($normalized, 'morte') || str_contains($normalized, 'liturgique');
        $vivante = str_contains($normalized, 'vivante');
        if ($ancienne && $vivante) {
            return '';
        }
        if ($ancienne) {
            return 'ancienne';
        }
        if ($vivante) {
            return 'vivante';
        }
        if (str_contains($normalized, 'capitale') || str_contains($normalized, 'cour')) {
            return 'capitale';
        }
        if (str_contains($normalized, 'commerce')) {
            return 'commerce';
        }

        return '';
    }

    private static function languageMatchesRestriction(string $name, string $restriction): bool
    {
        $tags = NpcCareerRules::LANGUAGE_TAGS[$name] ?? [];

        return in_array($restriction, $tags, true);
    }

    /**
     * @return list<string>
     */
    private static function namedJobs(string $text): array
    {
        $found = [];
        foreach (NpcCareerRules::JOB_NAMES as $name) {
            if (mb_stripos($text, $name) !== false) {
                $found[] = $name;
            }
        }
        if (mb_stripos($text, 'Herboriste') !== false && ! in_array('Alchimiste', $found, true)) {
            $found[] = 'Alchimiste';
        }
        if (mb_stripos($text, 'Calligraphe') !== false) {
            $found[] = 'Calligraphe';
        }

        return $found;
    }
}
