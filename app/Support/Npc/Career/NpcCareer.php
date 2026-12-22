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
            foreach (['tools', 'instruments', 'games', 'jobs'] as $kind) {
                $allowed = self::labelsForStyle($offer, $kind, $style);
                if ($allowed !== []) {
                    $row[$kind] = array_values(array_filter(
                        $row[$kind] ?? [],
                        static fn (string $label): bool => in_array($label, $allowed, true),
                    ));
                }
            }
            $allowedSaves = self::savesForStyle($offer, $style);
            if ($allowedSaves !== [] && isset($row['saves']) && is_array($row['saves'])) {
                $row['saves'] = array_values(array_filter(
                    $row['saves'],
                    static fn (string $column): bool => in_array($column, $allowedSaves, true),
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
     * Pose ou remplace la variante d’un seul emplacement de classe.
     *
     * @example $career->withClassSpellSlot(1, 1, 12943)
     */
    public function withClassSpellSlot(int $characterLevel, int $slotIndex, int $spellId): self
    {
        if (! in_array($characterLevel, NpcCareerRules::LEVELS, true) || $slotIndex <= 0 || $spellId <= 0) {
            return $this;
        }

        $levels = $this->levels;
        $row = $levels[$characterLevel] ?? [];
        $spells = [];
        $replaced = false;
        foreach ($row['spells'] ?? [] as $spell) {
            if ((int) ($spell['slot'] ?? 0) === $slotIndex) {
                $spells[] = ['slot' => $slotIndex, 'spell_id' => $spellId];
                $replaced = true;

                continue;
            }
            $spells[] = $spell;
        }
        if (! $replaced) {
            $spells[] = ['slot' => $slotIndex, 'spell_id' => $spellId];
        }
        $row['spells'] = $spells;
        $levels[$characterLevel] = $row;

        return self::fromArray(['levels' => $levels]);
    }

    /**
     * Ajoute une entrée au sac du niveau, sans doublon du même type et du même id.
     *
     * @param  array<string, mixed>  $addition
     *
     * @example $career->withAddition(4, ['type' => 'creature_spell', 'spell_id' => 457])
     */
    public function withAddition(int $level, array $addition): self
    {
        $normalized = self::normalizeAddition($addition);
        if ($normalized === null || ! in_array($level, NpcCareerRules::LEVELS, true)) {
            return $this;
        }
        if ($this->hasAddition($normalized)) {
            return $this;
        }

        $levels = $this->levels;
        $row = $levels[$level] ?? [];
        $additions = $row['additions'] ?? [];
        $additions[] = $normalized;
        $row['additions'] = $additions;
        $levels[$level] = $row;

        return self::fromArray(['levels' => $levels]);
    }

    /**
     * Retire une entrée du sac (sort de créature ou capacité ajoutée).
     *
     * @example $career->withoutAddition('creature_spell', 457)
     */
    public function withoutAddition(string $type, int $id): self
    {
        if ($id <= 0) {
            return $this;
        }

        $levels = $this->levels;
        foreach ($levels as $level => $row) {
            $kept = [];
            foreach ($row['additions'] ?? [] as $addition) {
                $additionType = (string) ($addition['type'] ?? '');
                $additionId = (int) ($addition['spell_id'] ?? $addition['id'] ?? 0);
                if ($additionType === $type && $additionId === $id) {
                    continue;
                }
                $kept[] = $addition;
            }
            if ($kept === []) {
                unset($row['additions']);
            } else {
                $row['additions'] = $kept;
            }
            $levels[$level] = $row;
        }

        return self::fromArray(['levels' => $levels]);
    }

    /**
     * Retire une maîtrise texte du sac (outil, jeu, métier, catégorie libre).
     *
     * @example $career->withoutLabeledAddition('tool', 'orbe')
     */
    public function withoutLabeledAddition(string $type, string $label, string $category = ''): self
    {
        $label = mb_strtolower(trim($label));
        $category = mb_strtolower(trim($category));
        if ($label === '') {
            return $this;
        }

        $levels = $this->levels;
        foreach ($levels as $level => $row) {
            $kept = [];
            foreach ($row['additions'] ?? [] as $addition) {
                $additionType = (string) ($addition['type'] ?? '');
                $additionLabel = mb_strtolower(trim((string) ($addition['label'] ?? '')));
                $additionCategory = mb_strtolower(trim((string) ($addition['category'] ?? '')));
                if ($additionType === $type && $additionLabel === $label && ($type !== 'custom' || $additionCategory === $category)) {
                    continue;
                }
                $kept[] = $addition;
            }
            if ($kept === []) {
                unset($row['additions']);
            } else {
                $row['additions'] = $kept;
            }
            $levels[$level] = $row;
        }

        return self::fromArray(['levels' => $levels]);
    }

    /**
     * Pose la liste d’ids d’un palier (langues choisies).
     *
     * @param  list<int>  $ids
     *
     * @example $career->withLevelIds(1, 'languages', [4, 9])
     */
    public function withLevelIds(int $level, string $key, array $ids): self
    {
        if (! NpcCareerRules::isSpecLevel($level) || ! in_array($key, ['languages'], true)) {
            return $this;
        }
        $levels = $this->levels;
        $row = $levels[$level] ?? [];
        $clean = [];
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $clean[] = $id;
            }
        }
        $clean = array_values(array_unique($clean));
        if ($clean === []) {
            unset($row[$key]);
        } else {
            $row[$key] = $clean;
        }
        if ($row === []) {
            unset($levels[$level]);
        } else {
            $levels[$level] = $row;
        }

        return self::fromArray(['levels' => $levels]);
    }

    /**
     * Pose la liste de libellés d’un palier (métiers choisis).
     *
     * @param  list<string>  $labels
     *
     * @example $career->withLevelLabels(1, 'jobs', ['Forgeron'])
     */
    public function withLevelLabels(int $level, string $key, array $labels): self
    {
        if (! NpcCareerRules::isSpecLevel($level) || ! in_array($key, ['jobs', 'tools', 'instruments', 'games'], true)) {
            return $this;
        }
        $levels = $this->levels;
        $row = $levels[$level] ?? [];
        $clean = [];
        foreach ($labels as $label) {
            $label = trim((string) $label);
            if ($label !== '') {
                $clean[] = $label;
            }
        }
        $clean = array_values(array_unique($clean));
        if ($clean === []) {
            unset($row[$key]);
        } else {
            $row[$key] = $clean;
        }
        if ($row === []) {
            unset($levels[$level]);
        } else {
            $levels[$level] = $row;
        }

        return self::fromArray(['levels' => $levels]);
    }

    /**
     * Remplace une capacité choisie d’un palier de spécialisation.
     *
     * @example $career->withReplacedSpecializationCapability(1, 55, 133)
     */
    public function withReplacedSpecializationCapability(int $level, int $fromId, int $toId): self
    {
        if ($fromId <= 0 || $toId <= 0 || ! NpcCareerRules::isSpecLevel($level)) {
            return $this;
        }

        $levels = $this->levels;
        $row = $levels[$level] ?? [];
        $ids = [];
        $replaced = false;
        foreach ($row['capabilities'] ?? [] as $id) {
            $id = (int) $id;
            if ($id === $fromId) {
                $ids[] = $toId;
                $replaced = true;

                continue;
            }
            $ids[] = $id;
        }
        if (! $replaced) {
            return $this;
        }
        $row['capabilities'] = array_values(array_unique($ids));
        $levels[$level] = $row;

        return self::fromArray(['levels' => $levels]);
    }

    /**
     * Pose une capacité de palier encore vide, sans dépasser le menu.
     *
     * @example $career->withSpecializationCapability(6, 55)
     */
    public function withSpecializationCapability(int $level, int $capabilityId): self
    {
        if ($capabilityId <= 0 || ! NpcCareerRules::isSpecLevel($level)) {
            return $this;
        }

        $levels = $this->levels;
        $row = $levels[$level] ?? [];
        $ids = [];
        foreach ($row['capabilities'] ?? [] as $id) {
            $ids[] = (int) $id;
        }
        if (! in_array($capabilityId, $ids, true)) {
            $ids[] = $capabilityId;
        }
        $row['capabilities'] = array_values(array_unique($ids));
        $levels[$level] = $row;

        return self::fromArray(['levels' => $levels]);
    }

    /**
     * Remplace une aptitude choisie d’un palier de spécialisation.
     *
     * @example $career->withReplacedSpecializationAptitude(1, 133, 134)
     */
    public function withReplacedSpecializationAptitude(int $level, int $fromId, int $toId): self
    {
        if ($fromId <= 0 || $toId <= 0 || ! NpcCareerRules::isSpecLevel($level)) {
            return $this;
        }

        $levels = $this->levels;
        $row = $levels[$level] ?? [];
        $ids = [];
        $replaced = false;
        foreach ($row['aptitudes'] ?? [] as $id) {
            $id = (int) $id;
            if ($id === $fromId) {
                $ids[] = $toId;
                $replaced = true;

                continue;
            }
            $ids[] = $id;
        }
        if (! $replaced) {
            return $this;
        }
        $row['aptitudes'] = array_values(array_unique($ids));
        $levels[$level] = $row;

        return self::fromArray(['levels' => $levels]);
    }

    /**
     * Pose une aptitude de palier encore vide, sans dépasser le menu.
     *
     * @example $career->withSpecializationAptitude(6, 40)
     */
    public function withSpecializationAptitude(int $level, int $aptitudeId): self
    {
        if ($aptitudeId <= 0 || ! NpcCareerRules::isSpecLevel($level)) {
            return $this;
        }

        $levels = $this->levels;
        $row = $levels[$level] ?? [];
        $ids = [];
        foreach ($row['aptitudes'] ?? [] as $id) {
            $ids[] = (int) $id;
        }
        if (! in_array($aptitudeId, $ids, true)) {
            $ids[] = $aptitudeId;
        }
        $row['aptitudes'] = array_values(array_unique($ids));
        $levels[$level] = $row;

        return self::fromArray(['levels' => $levels]);
    }

    /**
     * @param  array<string, mixed>  $addition
     */
    private function hasAddition(array $addition): bool
    {
        $type = (string) ($addition['type'] ?? '');
        $id = (int) ($addition['spell_id'] ?? $addition['id'] ?? 0);
        $label = mb_strtolower(trim((string) ($addition['label'] ?? '')));
        $category = mb_strtolower(trim((string) ($addition['category'] ?? '')));
        foreach ($this->levels as $row) {
            foreach ($row['additions'] ?? [] as $existing) {
                $existingType = (string) ($existing['type'] ?? '');
                if ($existingType !== $type) {
                    continue;
                }
                if (in_array($type, ['tool', 'instrument', 'game', 'job', 'custom'], true)) {
                    $existingLabel = mb_strtolower(trim((string) ($existing['label'] ?? '')));
                    $existingCategory = mb_strtolower(trim((string) ($existing['category'] ?? '')));
                    if ($existingLabel === $label && ($type !== 'custom' || $existingCategory === $category)) {
                        return true;
                    }

                    continue;
                }
                $existingId = (int) ($existing['spell_id'] ?? $existing['id'] ?? 0);
                if ($existingId === $id) {
                    return true;
                }
            }
        }

        return false;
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
        if ($type === 'custom') {
            $label = trim((string) ($addition['label'] ?? ''));
            $category = trim((string) ($addition['category'] ?? ''));
            if ($label === '' || $category === '') {
                return null;
            }

            return [
                'type' => 'custom',
                'category' => mb_substr($category, 0, 40),
                'label' => mb_substr($label, 0, 80),
            ];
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

    /**
     * @param  array<string, mixed>  $offer
     * @return list<string>
     */
    private static function labelsForStyle(array $offer, string $kind, string $style): array
    {
        $labels = is_array($offer[$kind] ?? null) ? $offer[$kind] : [];
        $extra = $offer['style_'.$kind][$style] ?? [];
        if (! is_array($extra)) {
            $extra = [];
        }
        $out = [];
        foreach ([...$labels, ...$extra] as $label) {
            if (is_string($label) && $label !== '') {
                $out[] = $label;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * @param  array<string, mixed>  $offer
     * @return list<string>
     */
    private static function savesForStyle(array $offer, string $style): array
    {
        $saves = [];
        if (isset($offer['save']) && is_string($offer['save']) && $offer['save'] !== '') {
            $saves[] = $offer['save'];
        }
        $extra = $offer['style_saves'][$style] ?? null;
        if (is_string($extra) && $extra !== '') {
            $saves[] = $extra;
        }

        return array_values(array_unique($saves));
    }
}
