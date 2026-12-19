<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

/**
 * Déduit la fiche d’une carrière : ce qui est allumé à un niveau, et la frise complète.
 *
 * @example $sheet = app(NpcCareerResolver::class)->present($career, $context)
 */
final class NpcCareerResolver
{
    /**
     * @return array<string, mixed>
     */
    public function present(NpcCareer $career, NpcCareerContext $context): array
    {
        $points = array_fill_keys(NpcCareerRules::ABILITIES, 8);
        $bonus = array_fill_keys(NpcCareerRules::ABILITIES, 0);
        /** @var array<string, int|null> */
        $forced = array_fill_keys(NpcCareerRules::ABILITIES, null);

        $classSpells = [];
        $creatureSpells = [];
        $capabilities = [];
        $aptitudes = [];
        $languages = [];
        $traits = [];
        $skills = [];
        $saves = [];
        $extras = [];
        $notes = [];
        $scoresByLevel = [];

        if ($context->passive !== null) {
            $capabilities[] = $this->entry($context->passive['id'], 'passive', 1, null);
        }
        if ($context->commonLanguageId !== null) {
            $languages[] = $this->entry($context->commonLanguageId, 'class', 1, null);
        }
        foreach ($context->classLanguages as $language) {
            $id = (int) ($language['id'] ?? 0);
            if ($id > 0) {
                $languages[] = $this->entry($id, 'class', 1, null);
            }
        }

        foreach (NpcCareerRules::LEVELS as $level) {
            $row = $career->level($level);
            $this->applyPoints($level, $row, $points);
            $this->applyStats($row, $bonus, $forced);

            foreach ($row['spells'] ?? [] as $spell) {
                $classSpells[] = [
                    'spell_id' => (int) $spell['spell_id'],
                    'character_level' => $level,
                    'slot_index' => (int) $spell['slot'],
                    'origin' => 'class',
                    'acquired_level' => $level,
                    'removed_at' => null,
                ];
            }

            foreach ($context->classCapabilities as $capability) {
                if ((int) $capability['level'] === $level) {
                    $capabilities[] = $this->entry((int) $capability['id'], 'class', $level, null);
                }
            }

            $offer = $context->specialization['levels'][$level] ?? null;
            if (is_array($offer)) {
                foreach ($this->masteryNotes($offer['masteries'] ?? [], $level) as $note) {
                    $notes[] = $note;
                }
                if ($level >= 3) {
                    $style = $career->style();
                    $styleBlock = $style !== null ? ($offer['style_masteries'][$style] ?? null) : null;
                    if (is_array($styleBlock)) {
                        foreach ($this->masteryNotes($styleBlock, $level) as $note) {
                            $notes[] = $note;
                        }
                    }
                }
                foreach ($offer['capabilities'] ?? [] as $capability) {
                    if (($capability['imposed'] ?? false) === true && (int) ($capability['id'] ?? 0) > 0) {
                        $capabilities[] = $this->entry((int) $capability['id'], 'signature', $level, null);
                    }
                }
                $save = $offer['save'] ?? null;
                if (is_string($save) && $save !== '') {
                    $saves[] = [
                        'column' => $save,
                        'origin' => 'specialization',
                        'acquired_level' => $level,
                        'removed_at' => null,
                    ];
                }
                foreach ($offer['granted_tools'] ?? [] as $label) {
                    $label = trim((string) $label);
                    if ($label === '') {
                        continue;
                    }
                    $extras[] = [
                        'type' => 'tool',
                        'label' => $label,
                        'origin' => 'specialization',
                        'acquired_level' => $level,
                    ];
                }
            }
            if ($level === 3 && is_array($offer)) {
                $style = $career->style();
                $styleSave = $style !== null ? ($offer['style_saves'][$style] ?? null) : null;
                if (is_string($styleSave) && $styleSave !== '') {
                    $saves[] = [
                        'column' => $styleSave,
                        'origin' => 'specialization',
                        'acquired_level' => $level,
                        'removed_at' => null,
                    ];
                }
            }

            foreach ($row['capabilities'] ?? [] as $id) {
                $capabilities[] = $this->entry((int) $id, 'specialization', $level, null);
            }
            foreach ($row['aptitudes'] ?? [] as $id) {
                $aptitudes[] = $this->entry((int) $id, 'specialization', $level, null);
            }
            foreach ($row['skills'] ?? [] as $column) {
                $skills[] = [
                    'column' => $column,
                    'rank' => 1,
                    'origin' => 'specialization',
                    'acquired_level' => $level,
                    'removed_at' => null,
                ];
            }
            foreach ($row['expertises'] ?? [] as $column) {
                $skills[] = [
                    'column' => $column,
                    'rank' => 2,
                    'origin' => 'specialization',
                    'acquired_level' => $level,
                    'removed_at' => null,
                ];
            }
            foreach ($row['languages'] ?? [] as $id) {
                if ((int) $id > 0) {
                    $languages[] = $this->entry((int) $id, 'specialization', $level, null);
                }
            }
            foreach ($row['saves'] ?? [] as $column) {
                $saves[] = [
                    'column' => $column,
                    'origin' => 'specialization',
                    'acquired_level' => $level,
                    'removed_at' => null,
                ];
            }
            if (isset($row['trait_id'])) {
                $traits[] = $this->entry((int) $row['trait_id'], 'specialization', $level, null);
            }
            if (($row['ability']['mode'] ?? '') === 'trait') {
                $traits[] = $this->entry((int) $row['ability']['trait_id'], 'class', $level, null);
            }
            foreach (['tools', 'instruments', 'games', 'jobs'] as $kind) {
                foreach ($row[$kind] ?? [] as $label) {
                    $extras[] = [
                        'type' => $kind === 'jobs' ? 'job' : rtrim($kind, 's'),
                        'label' => $label,
                        'origin' => 'specialization',
                        'acquired_level' => $level,
                    ];
                }
            }

            foreach ($row['additions'] ?? [] as $addition) {
                $this->pushAddition($addition, $level, $classSpells, $creatureSpells, $capabilities, $aptitudes, $languages, $traits, $skills, $saves, $extras);
            }

            foreach ($row['removals'] ?? [] as $removal) {
                $this->applyRemoval($removal, $level, $capabilities, $languages, $skills, $saves);
            }

            $scoresByLevel[$level] = $this->scoreValues($points, $bonus, $forced);
        }

        return [
            'adjusted' => $career->isAdjusted(),
            'style' => $career->style(),
            'scores_by_level' => $scoresByLevel,
            'class_spells' => $this->uniqueSpells($classSpells),
            'creature_spells' => $this->uniqueSpells($creatureSpells),
            'capabilities' => $this->uniqueEntries($capabilities),
            'aptitudes' => $this->uniqueEntries($aptitudes),
            'languages' => $this->uniqueEntries($languages),
            'traits' => $this->uniqueEntries($traits),
            'skills' => $this->strongestSkills($skills),
            'saves' => $this->uniqueColumns($saves),
            'extras' => $extras,
            'notes' => $notes,
        ];
    }

    /**
     * Tranche allumée au niveau demandé, pour la projection et le runtime.
     *
     * @param  array<string, mixed>  $presented
     * @return array<string, mixed>
     */
    public function active(array $presented, int $level): array
    {
        $level = max(1, min(20, $level));
        $keep = static function (array $row) use ($level): bool {
            $acquired = (int) ($row['acquired_level'] ?? 1);
            $removed = $row['removed_at'] ?? null;

            return $acquired <= $level && ($removed === null || (int) $removed > $level);
        };

        $skills = array_values(array_filter($presented['skills'], $keep));
        $saves = array_values(array_filter($presented['saves'], $keep));
        $profile = [];
        foreach (NpcCareerRules::SKILL_LABELS as $column) {
            $profile[$column] = 0;
        }
        foreach (NpcCareerRules::SAVE_BY_ABILITY as $column) {
            $profile[$column] = 0;
        }
        foreach ($skills as $skill) {
            $column = (string) $skill['column'];
            $profile[$column] = max($profile[$column] ?? 0, (int) $skill['rank']);
        }
        foreach ($saves as $save) {
            $profile[(string) $save['column']] = 1;
        }

        return [
            'scores' => $presented['scores_by_level'][$level] ?? $presented['scores_by_level'][(string) $level] ?? [],
            'class_spells' => array_values(array_filter($presented['class_spells'], $keep)),
            'creature_spells' => array_values(array_filter($presented['creature_spells'], $keep)),
            'capabilities' => array_values(array_filter($presented['capabilities'], $keep)),
            'aptitudes' => array_values(array_filter($presented['aptitudes'], $keep)),
            'languages' => array_values(array_filter($presented['languages'], $keep)),
            'traits' => array_values(array_filter($presented['traits'], $keep)),
            'skills' => $skills,
            'saves' => $saves,
            'extras' => array_values(array_filter($presented['extras'], $keep)),
            'notes' => array_values(array_filter($presented['notes'] ?? [], $keep)),
            'mastery_profile' => $profile,
        ];
    }

    /**
     * @param  array<string, int>  $points
     * @param  array<string, mixed>  $row
     */
    private function applyPoints(int $level, array $row, array &$points): void
    {
        if ($level === 1 && isset($row['scores'])) {
            foreach (NpcCareerRules::ABILITIES as $ability) {
                if (array_key_exists($ability, $row['scores'])) {
                    $points[$ability] = (int) $row['scores'][$ability];
                }
            }
        }
        if (($row['ability']['mode'] ?? '') === 'points') {
            foreach ($row['ability']['grants'] ?? [] as $ability => $amount) {
                if (isset($points[$ability])) {
                    $points[$ability] += (int) $amount;
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, int>  $bonus
     * @param  array<string, int|null>  $forced
     */
    private function applyStats(array $row, array &$bonus, array &$forced): void
    {
        foreach ($row['stats'] ?? [] as $ability => $stat) {
            if (! isset($bonus[$ability])) {
                continue;
            }
            if (($stat['mode'] ?? '') === 'forced') {
                $forced[$ability] = (int) $stat['value'];
            } else {
                $forced[$ability] = null;
                $bonus[$ability] += (int) $stat['value'];
            }
        }
    }

    /**
     * @param  array<string, int>  $points
     * @param  array<string, int>  $bonus
     * @param  array<string, int|null>  $forced
     * @return array<string, array{value: int, forced: bool}>
     */
    private function scoreValues(array $points, array $bonus, array $forced): array
    {
        $values = [];
        foreach (NpcCareerRules::ABILITIES as $ability) {
            if ($forced[$ability] !== null) {
                $values[$ability] = ['value' => (int) $forced[$ability], 'forced' => true];
            } else {
                $values[$ability] = [
                    'value' => $points[$ability] + $bonus[$ability],
                    'forced' => false,
                ];
            }
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $addition
     * @param  list<array<string, mixed>>  $classSpells
     * @param  list<array<string, mixed>>  $creatureSpells
     * @param  list<array<string, mixed>>  $capabilities
     * @param  list<array<string, mixed>>  $aptitudes
     * @param  list<array<string, mixed>>  $languages
     * @param  list<array<string, mixed>>  $traits
     * @param  list<array<string, mixed>>  $skills
     * @param  list<array<string, mixed>>  $saves
     * @param  list<array<string, mixed>>  $extras
     */
    private function pushAddition(
        array $addition,
        int $level,
        array &$classSpells,
        array &$creatureSpells,
        array &$capabilities,
        array &$aptitudes,
        array &$languages,
        array &$traits,
        array &$skills,
        array &$saves,
        array &$extras,
    ): void {
        $type = (string) ($addition['type'] ?? '');
        if ($type === 'spell') {
            $classSpells[] = [
                'spell_id' => (int) $addition['spell_id'],
                'character_level' => $level,
                'slot_index' => null,
                'origin' => 'addition',
                'acquired_level' => $level,
                'removed_at' => null,
            ];
        } elseif ($type === 'creature_spell') {
            $creatureSpells[] = [
                'spell_id' => (int) $addition['spell_id'],
                'character_level' => $level,
                'slot_index' => null,
                'origin' => 'addition',
                'acquired_level' => $level,
                'removed_at' => null,
            ];
        } elseif ($type === 'capability') {
            $capabilities[] = $this->entry((int) $addition['id'], 'addition', $level, null);
        } elseif ($type === 'aptitude') {
            $aptitudes[] = $this->entry((int) $addition['id'], 'addition', $level, null);
        } elseif ($type === 'language') {
            $languages[] = $this->entry((int) $addition['id'], 'addition', $level, null);
        } elseif ($type === 'trait') {
            $traits[] = $this->entry((int) $addition['id'], 'addition', $level, null);
        } elseif ($type === 'skill' || $type === 'expertise') {
            $skills[] = [
                'column' => (string) $addition['column'],
                'rank' => $type === 'expertise' ? 2 : 1,
                'origin' => 'addition',
                'acquired_level' => $level,
                'removed_at' => null,
            ];
        } elseif ($type === 'save') {
            $saves[] = [
                'column' => (string) $addition['column'],
                'origin' => 'addition',
                'acquired_level' => $level,
                'removed_at' => null,
            ];
        } elseif (in_array($type, ['tool', 'instrument', 'game', 'job', 'custom'], true)) {
            $extras[] = [
                'type' => $type,
                'label' => (string) $addition['label'],
                'category' => $type === 'custom' ? (string) ($addition['category'] ?? '') : '',
                'origin' => 'addition',
                'acquired_level' => $level,
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $removal
     * @param  list<array<string, mixed>>  $capabilities
     * @param  list<array<string, mixed>>  $languages
     * @param  list<array<string, mixed>>  $skills
     * @param  list<array<string, mixed>>  $saves
     */
    private function applyRemoval(array $removal, int $level, array &$capabilities, array &$languages, array &$skills, array &$saves): void
    {
        $type = (string) ($removal['type'] ?? '');
        if ($type === 'passive') {
            foreach ($capabilities as &$row) {
                if ($row['origin'] === 'passive' && $row['removed_at'] === null) {
                    $row['removed_at'] = $level;
                }
            }
            unset($row);
        }
        if ($type === 'signature') {
            foreach ($capabilities as &$row) {
                if ($row['origin'] === 'signature' && $row['removed_at'] === null) {
                    $row['removed_at'] = $level;
                }
            }
            unset($row);
        }
        if (in_array($type, ['class_capability', 'capability'], true)) {
            $id = (int) ($removal['id'] ?? 0);
            foreach ($capabilities as &$row) {
                if ((int) $row['id'] === $id && $row['removed_at'] === null) {
                    $row['removed_at'] = $level;
                }
            }
            unset($row);
        }
        if ($type === 'common') {
            foreach ($languages as &$row) {
                if ($row['origin'] === 'class' && $row['removed_at'] === null) {
                    $row['removed_at'] = $level;
                }
            }
            unset($row);
        }
        if ($type === 'skill') {
            $column = (string) ($removal['column'] ?? '');
            foreach ($skills as &$row) {
                if ($row['column'] === $column && $row['removed_at'] === null) {
                    $row['removed_at'] = $level;
                }
            }
            unset($row);
        }
        if ($type === 'save') {
            $column = (string) ($removal['column'] ?? '');
            foreach ($saves as &$row) {
                if ($row['column'] === $column && $row['removed_at'] === null) {
                    $row['removed_at'] = $level;
                }
            }
            unset($row);
        }
    }

    /**
     * @return array{id: int, origin: string, acquired_level: int, removed_at: int|null}
     */
    private function entry(int $id, string $origin, int $level, ?int $removedAt): array
    {
        return [
            'id' => $id,
            'origin' => $origin,
            'acquired_level' => $level,
            'removed_at' => $removedAt,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function uniqueEntries(array $rows): array
    {
        $byId = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            if (! isset($byId[$id]) || (int) $row['acquired_level'] < (int) $byId[$id]['acquired_level']) {
                $byId[$id] = $row;
            } elseif ($row['removed_at'] !== null && $byId[$id]['removed_at'] === null) {
                $byId[$id]['removed_at'] = $row['removed_at'];
            }
        }

        return array_values($byId);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function uniqueSpells(array $rows): array
    {
        $out = [];
        $seen = [];
        foreach ($rows as $row) {
            $key = $row['origin'].':'.$row['spell_id'].':'.$row['character_level'].':'.($row['slot_index'] ?? '');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $row;
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function strongestSkills(array $rows): array
    {
        $byColumn = [];
        foreach ($rows as $row) {
            $column = (string) $row['column'];
            if (! isset($byColumn[$column]) || (int) $row['rank'] > (int) $byColumn[$column]['rank']) {
                $byColumn[$column] = $row;
            } elseif ($row['removed_at'] !== null && ($byColumn[$column]['removed_at'] ?? null) === null && (int) $row['rank'] === (int) $byColumn[$column]['rank']) {
                $byColumn[$column]['removed_at'] = $row['removed_at'];
            }
        }

        return array_values($byColumn);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function uniqueColumns(array $rows): array
    {
        $byColumn = [];
        foreach ($rows as $row) {
            $column = (string) $row['column'];
            if (! isset($byColumn[$column])) {
                $byColumn[$column] = $row;
            }
        }

        return array_values($byColumn);
    }

    /**
     * Textes de maîtrise hors compétences et sauvegardes.
     *
     * @param  array<string, mixed>  $block
     * @return list<array{label: string, text: string, origin: string, acquired_level: int, removed_at: null}>
     */
    private function masteryNotes(array $block, int $level): array
    {
        $skip = ['Compétences', 'Jets de sauvegarde', 'Points', 'Style'];
        $notes = [];
        foreach ($block as $key => $text) {
            if (! is_string($key) || in_array($key, $skip, true)) {
                continue;
            }
            $text = trim((string) $text);
            if ($text === '') {
                continue;
            }
            $notes[] = [
                'label' => $key,
                'text' => $text,
                'origin' => 'specialization',
                'acquired_level' => $level,
                'removed_at' => null,
            ];
        }

        return $notes;
    }
}
