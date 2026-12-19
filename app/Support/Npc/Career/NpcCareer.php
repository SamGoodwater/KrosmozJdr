<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

/**
 * Carrière d’un PNJ : décisions des niveaux 1 à 20.
 *
 * Le niveau de la créature n’allume que les niveaux déjà atteints.
 * Les trous sont permis. Un retrait, un ajout ou un écart de score marque la carrière comme ajustée.
 *
 * @example
 * $career = NpcCareer::fromArray($npc->career);
 * $career->style();
 */
final class NpcCareer
{
    /**
     * @param  array<int, array<string, mixed>>  $levels
     */
    private function __construct(private array $levels) {}

    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    public static function fromArray(?array $payload): self
    {
        $raw = is_array($payload['levels'] ?? null) ? $payload['levels'] : [];
        $levels = [];
        foreach (NpcCareerRules::LEVELS as $level) {
            $row = $raw[$level] ?? $raw[(string) $level] ?? null;
            if (! is_array($row)) {
                continue;
            }
            $normalized = self::normalizeLevel($level, $row);
            if ($normalized !== []) {
                $levels[$level] = $normalized;
            }
        }

        return new self($levels);
    }

    /**
     * @return array{levels: array<string, array<string, mixed>>}
     */
    public function toArray(): array
    {
        $levels = [];
        foreach ($this->levels as $level => $row) {
            $levels[(string) $level] = $row;
        }

        return ['levels' => $levels];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function levels(): array
    {
        return $this->levels;
    }

    /**
     * @return array<string, mixed>
     */
    public function level(int $level): array
    {
        return $this->levels[$level] ?? [];
    }

    public function style(): ?string
    {
        $style = $this->level(3)['style'] ?? null;

        return is_string($style) && $style !== '' ? $style : null;
    }

    public function isAdjusted(): bool
    {
        foreach ($this->levels as $row) {
            if (($row['removals'] ?? []) !== [] || ($row['additions'] ?? []) !== [] || ($row['stats'] ?? []) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * La carrière porte une décision de scores (répartition, bonus, total forcé, +2).
     */
    public function definesAbilityScores(): bool // pragma: allowlist secret
    {
        foreach ($this->levels as $row) {
            if (isset($row['scores']) || isset($row['stats'])) {
                return true; // pragma: allowlist secret
            }
            if (($row['ability']['mode'] ?? '') === 'points') {
                return true; // pragma: allowlist secret
            }
        }

        return false; // pragma: allowlist secret
    }

    /**
     * Efface les décisions de classe. Le sac (ajouts) reste.
     */
    public function withoutClassChoices(): self
    {
        $levels = $this->levels;
        foreach ($levels as $level => $row) {
            unset($row['spells'], $row['scores'], $row['ability']);
            $row['removals'] = array_values(array_filter(
                $row['removals'] ?? [],
                static fn (array $removal): bool => ! in_array($removal['type'] ?? '', ['passive', 'class_capability'], true),
            ));
            $levels[$level] = $row;
        }

        return self::fromArray(['levels' => $levels]);
    }

    /**
     * Efface le style et les décisions de spécialisation. Le sac reste.
     */
    public function withoutSpecializationChoices(): self
    {
        $levels = $this->levels;
        foreach ($levels as $level => $row) {
            unset(
                $row['style'],
                $row['capabilities'],
                $row['aptitudes'],
                $row['skills'],
                $row['expertises'],
                $row['languages'],
                $row['tools'],
                $row['instruments'],
                $row['games'],
                $row['jobs'],
                $row['saves'],
                $row['trait_id'],
            );
            $row['removals'] = array_values(array_filter(
                $row['removals'] ?? [],
                static fn (array $removal): bool => ! in_array($removal['type'] ?? '', ['signature', 'skill', 'save', 'capability'], true),
            ));
            $levels[$level] = $row;
        }

        return self::fromArray(['levels' => $levels]);
    }

    /**
     * Retire des choix légitimes les options qui ne sont plus celles du style.
     *
     * @param  array<string, mixed>|null  $specialization  Progression ({@see SpecializationProgressionCatalog})
     */
    public function pruneStyle(?array $specialization): self
    {
        $style = $this->style();
        if ($style === null || $specialization === null) {
            return $this;
        }

        $levels = $this->levels;
        foreach (NpcCareerRules::SPEC_LEVELS as $level) {
            if (! isset($levels[$level])) {
                continue;
            }
            $offer = $specialization['levels'][$level] ?? $specialization['levels'][(string) $level] ?? null;
            if (! is_array($offer)) {
                continue;
            }
            $row = $levels[$level];
            $row['capabilities'] = self::filterIdsForStyle($row['capabilities'] ?? [], $offer['capabilities'] ?? [], $style);
            $row['aptitudes'] = self::filterIdsForStyle($row['aptitudes'] ?? [], $offer['aptitudes'] ?? [], $style);
            $allowedSkills = self::skillsForStyle($offer, $style);
            if ($allowedSkills !== []) {
                $row['skills'] = array_values(array_filter(
                    $row['skills'] ?? [],
                    static fn (string $column): bool => in_array($column, $allowedSkills, true),
                ));
                $row['expertises'] = array_values(array_filter(
                    $row['expertises'] ?? [],
                    static fn (string $column): bool => in_array($column, $allowedSkills, true),
                ));
            }
            $levels[$level] = $row;
        }

        return self::fromArray(['levels' => $levels]);
    }

    /**
     * Pose les variantes de sorts de classe, en remplaçant les emplacements cités.
     *
     * @param  list<array{spell_id: int, character_level: int, slot_index: int}>  $slots
     */
    public function withClassSpellSlots(array $slots): self
    {
        $levels = $this->levels;
        foreach ($levels as $level => $row) {
            unset($row['spells']);
            $levels[$level] = $row;
        }
        foreach ($slots as $slot) {
            $level = (int) $slot['character_level'];
            if (! in_array($level, NpcCareerRules::LEVELS, true)) {
                continue;
            }
            $row = $levels[$level] ?? [];
            $spells = $row['spells'] ?? [];
            $spells[] = [
                'slot' => (int) $slot['slot_index'],
                'spell_id' => (int) $slot['spell_id'],
            ];
            $row['spells'] = $spells;
            $levels[$level] = $row;
        }

        return self::fromArray(['levels' => $levels]);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function normalizeLevel(int $level, array $row): array
    {
        $out = [];

        if ($level === 3) {
            $style = isset($row['style']) ? trim((string) $row['style']) : '';
            if ($style !== '') {
                $out['style'] = mb_substr($style, 0, 64);
            }
        }

        $spells = [];
        foreach (is_array($row['spells'] ?? null) ? $row['spells'] : [] as $spell) {
            if (! is_array($spell)) {
                continue;
            }
            $spellId = (int) ($spell['spell_id'] ?? 0);
            $slot = (int) ($spell['slot'] ?? $spell['slot_index'] ?? 0);
            if ($spellId <= 0 || $slot <= 0) {
                continue;
            }
            $spells[] = ['slot' => $slot, 'spell_id' => $spellId];
        }
        if ($spells !== []) {
            $out['spells'] = $spells;
        }

        if ($level === 1 && is_array($row['scores'] ?? null)) {
            $scores = [];
            foreach (NpcCareerRules::ABILITIES as $ability) {
                if (! array_key_exists($ability, $row['scores'])) {
                    continue;
                }
                $scores[$ability] = (int) $row['scores'][$ability];
            }
            if ($scores !== []) {
                $out['scores'] = $scores;
            }
        }

        if (in_array($level, [4, 10, 16], true) && is_array($row['ability'] ?? null)) {
            $mode = (string) ($row['ability']['mode'] ?? '');
            if ($mode === 'trait') {
                $traitId = (int) ($row['ability']['trait_id'] ?? 0);
                if ($traitId > 0) {
                    $out['ability'] = ['mode' => 'trait', 'trait_id' => $traitId];
                }
            } elseif ($mode === 'points' && is_array($row['ability']['grants'] ?? null)) {
                $grants = [];
                foreach (NpcCareerRules::ABILITIES as $ability) {
                    $amount = (int) ($row['ability']['grants'][$ability] ?? 0);
                    if ($amount > 0) {
                        $grants[$ability] = $amount;
                    }
                }
                if ($grants !== []) {
                    $out['ability'] = ['mode' => 'points', 'grants' => $grants];
                }
            }
        }

        foreach (['capabilities', 'aptitudes', 'languages'] as $key) {
            $ids = self::idList($row[$key] ?? []);
            if ($ids !== []) {
                $out[$key] = $ids;
            }
        }

        foreach (['skills', 'expertises', 'saves'] as $key) {
            $columns = [];
            foreach (is_array($row[$key] ?? null) ? $row[$key] : [] as $column) {
                if (is_string($column) && $column !== '') {
                    $columns[] = $column;
                }
            }
            $columns = array_values(array_unique($columns));
            if ($columns !== []) {
                $out[$key] = $columns;
            }
        }

        foreach (['tools', 'instruments', 'games', 'jobs'] as $key) {
            $labels = [];
            foreach (is_array($row[$key] ?? null) ? $row[$key] : [] as $label) {
                $label = trim((string) $label);
                if ($label !== '') {
                    $labels[] = mb_substr($label, 0, 80);
                }
            }
            if ($labels !== []) {
                $out[$key] = array_values(array_unique($labels));
            }
        }

        $traitId = (int) ($row['trait_id'] ?? 0);
        if ($traitId > 0 && in_array($level, NpcCareerRules::TRAIT_INSTEAD_LEVELS, true)) {
            $out['trait_id'] = $traitId;
        }

        $removals = [];
        foreach (is_array($row['removals'] ?? null) ? $row['removals'] : [] as $removal) {
            if (! is_array($removal)) {
                continue;
            }
            $type = (string) ($removal['type'] ?? '');
            if (! in_array($type, ['passive', 'class_capability', 'signature', 'capability', 'common', 'skill', 'save'], true)) {
                continue;
            }
            $item = ['type' => $type];
            if (in_array($type, ['class_capability', 'capability'], true)) {
                $id = (int) ($removal['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $item['id'] = $id;
            }
            if (in_array($type, ['skill', 'save'], true)) {
                $column = (string) ($removal['column'] ?? '');
                if ($column === '') {
                    continue;
                }
                $item['column'] = $column;
            }
            $removals[] = $item;
        }
        if ($removals !== []) {
            $out['removals'] = $removals;
        }

        $additions = [];
        foreach (is_array($row['additions'] ?? null) ? $row['additions'] : [] as $addition) {
            if (! is_array($addition)) {
                continue;
            }
            $normalized = self::normalizeAddition($addition);
            if ($normalized !== null) {
                $additions[] = $normalized;
            }
        }
        if ($additions !== []) {
            $out['additions'] = $additions;
        }

        $stats = [];
        foreach (is_array($row['stats'] ?? null) ? $row['stats'] : [] as $ability => $stat) {
            if (! is_string($ability) || ! in_array($ability, NpcCareerRules::ABILITIES, true) || ! is_array($stat)) {
                continue;
            }
            $mode = (string) ($stat['mode'] ?? '');
            if (! in_array($mode, ['bonus', 'forced'], true)) {
                continue;
            }
            $stats[$ability] = ['mode' => $mode, 'value' => (int) ($stat['value'] ?? 0)];
        }
        if ($stats !== []) {
            $out['stats'] = $stats;
        }

        return $out;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function normalizeAddition(array $addition): ?array
    {
        $type = (string) ($addition['type'] ?? '');
        $idTypes = [
            'spell' => 'spell_id',
            'creature_spell' => 'spell_id',
            'capability' => 'id',
            'aptitude' => 'id',
            'language' => 'id',
            'trait' => 'id',
        ];
        if (isset($idTypes[$type])) {
            $field = $idTypes[$type];
            $id = (int) ($addition[$field] ?? $addition['id'] ?? $addition['spell_id'] ?? 0);
            if ($id <= 0) {
                return null;
            }

            return ['type' => $type, $field => $id];
        }
        if (in_array($type, ['skill', 'expertise', 'save'], true)) {
            $column = (string) ($addition['column'] ?? '');
            if ($column === '') {
                return null;
            }

            return ['type' => $type, 'column' => $column];
        }
        if (in_array($type, ['tool', 'instrument', 'game', 'job'], true)) {
            $label = trim((string) ($addition['label'] ?? ''));
            if ($label === '') {
                return null;
            }

            return ['type' => $type, 'label' => mb_substr($label, 0, 80)];
        }

        return null;
    }

    /**
     * @return list<int>
     */
    private static function idList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }
        $ids = [];
        foreach ($value as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  list<int>  $ids
     * @param  list<array<string, mixed>>  $offers
     * @return list<int>
     */
    private static function filterIdsForStyle(array $ids, array $offers, string $style): array
    {
        $allowed = [];
        $known = false;
        foreach ($offers as $offer) {
            if (! is_array($offer)) {
                continue;
            }
            $id = (int) ($offer['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $known = true;
            $offerStyle = isset($offer['style']) && is_string($offer['style']) && $offer['style'] !== ''
                ? $offer['style']
                : null;
            if ($offerStyle !== null && $offerStyle !== $style) {
                continue;
            }
            $allowed[$id] = true;
        }
        if (! $known) {
            return $ids;
        }

        return array_values(array_filter($ids, static fn (int $id): bool => isset($allowed[$id])));
    }

    /**
     * @param  array<string, mixed>  $offer
     * @return list<string>
     */
    private static function skillsForStyle(array $offer, string $style): array
    {
        $skills = is_array($offer['skills'] ?? null) ? $offer['skills'] : [];
        $extra = $offer['style_skills'][$style] ?? [];
        if (! is_array($extra)) {
            $extra = [];
        }

        return array_values(array_unique([...$skills, ...$extra]));
    }
}
