<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Models\Entity\Aptitude;
use App\Models\Entity\Breed;
use App\Models\Entity\Capability;
use App\Models\Entity\CreatureTrait;
use App\Models\Entity\Language;
use App\Models\Entity\Spell;
use App\Models\Pivots\BreedSpellPivot;
use Illuminate\Validation\ValidationException;

/**
 * Contrôle le barème des choix légitimes et l’existence des ids du sac.
 *
 * @example NpcCareerValidator::validate($career, $breedId, $progression)
 */
final class NpcCareerValidator
{
    /**
     * @param  array<string, mixed>|null  $specialization
     */
    public static function validate(NpcCareer $career, ?int $breedId, ?array $specialization): void
    {
        $errors = [];
        $ids = self::collectIds($career);

        $spellIds = self::existingIds(Spell::class, $ids['spells']);
        $capabilityIds = self::existingIds(Capability::class, $ids['capabilities']);
        $aptitudeIds = self::existingIds(Aptitude::class, $ids['aptitudes']);
        $languageIds = self::existingIds(Language::class, $ids['languages']);
        $traits = self::traits($ids['traits']);
        $breedSlots = self::breedSlots($breedId);
        $breed = $breedId !== null ? Breed::query()->find($breedId) : null;

        foreach ($career->levels() as $level => $row) {
            self::validateRowSize($level, $row, $errors);
            self::validateSpells($level, $row, $breedId, $breedSlots, $spellIds, $errors);
            self::validateScores($level, $row, $errors);
            self::validateAbility($level, $row, $traits, $errors);
            self::validateStats($level, $row, $errors);
            self::validateSpecialization($level, $row, $career, $specialization, $capabilityIds, $aptitudeIds, $languageIds, $traits, $breed, $errors);
            self::validateAdditions($level, $row, $spellIds, $capabilityIds, $aptitudeIds, $languageIds, $traits, $errors);
            self::validateRemovals($row, $capabilityIds, $errors);
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, list<int>>  $breedSlots
     * @param  array<int, true>  $spellIds
     * @param  array<string, string>  $errors
     */
    private static function validateSpells(int $level, array $row, ?int $breedId, array $breedSlots, array $spellIds, array &$errors): void
    {
        $seen = [];
        foreach ($row['spells'] ?? [] as $index => $spell) {
            $slot = (int) $spell['slot'];
            $spellId = (int) $spell['spell_id'];
            $key = $level.':'.$slot;
            if (isset($seen[$key])) {
                $errors["career.levels.{$level}.spells.{$index}"] = 'Deux variantes pour le même emplacement.';

                continue;
            }
            $seen[$key] = true;
            if ($breedId === null) {
                $errors["career.levels.{$level}.spells.{$index}"] = 'Pas de classe : aucun sort de grimoire.';

                continue;
            }
            if (! isset($spellIds[$spellId])) {
                $errors["career.levels.{$level}.spells.{$index}"] = "Sort #{$spellId} introuvable.";

                continue;
            }
            $allowed = $breedSlots[$key] ?? [];
            if (! in_array($spellId, $allowed, true)) {
                $errors["career.levels.{$level}.spells.{$index}"] = "Sort #{$spellId} hors de l’emplacement {$level}/{$slot}.";
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, string>  $errors
     */
    private static function validateScores(int $level, array $row, array &$errors): void
    {
        if ($level !== 1 || ! isset($row['scores'])) {
            return;
        }
        $scores = $row['scores'];
        foreach (NpcCareerRules::ABILITIES as $ability) {
            if (! array_key_exists($ability, $scores)) {
                $errors['career.levels.1.scores'] = 'Les six caractéristiques doivent être réparties ensemble.';

                return;
            }
        }
        $dump = 0;
        $delta = 0;
        $cap = NpcCareerRules::scoreCap(1);
        foreach (NpcCareerRules::ABILITIES as $ability) {
            $score = (int) $scores[$ability];
            if ($score < 6 || $score > $cap) {
                $errors["career.levels.1.scores.{$ability}"] = "Score hors limites (6–{$cap}).";
            }
            if ($score < 8) {
                if ($score !== 6) {
                    $errors["career.levels.1.scores.{$ability}"] = 'Seul un score à 6 est permis sous 8.';
                }
                $dump++;
            }
            $delta += $score - 8;
        }
        if ($dump > 1) {
            $errors['career.levels.1.scores'] = 'Une seule caractéristique peut descendre à 6.';
        }
        if ($delta !== 10) {
            $errors['career.levels.1.scores'] = 'La somme (score − 8) doit faire 10. Une caractéristique à 6 rend 2 points, qui doivent être redépensés.';
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<int, bool>  $traits  id → disponible pour un personnage
     * @param  array<string, string>  $errors
     */
    private static function validateAbility(int $level, array $row, array $traits, array &$errors): void
    {
        if (! isset($row['ability'])) {
            return;
        }
        $ability = $row['ability'];
        if (($ability['mode'] ?? '') === 'points') {
            $sum = 0;
            foreach ($ability['grants'] ?? [] as $abilityKey => $amount) {
                if (! is_string($abilityKey) || ! in_array($abilityKey, NpcCareerRules::ABILITIES, true)) {
                    $errors["career.levels.{$level}.ability"] = 'Caractéristique inconnue.';

                    return;
                }
                $amount = (int) $amount;
                if ($amount < 0 || $amount > 2) {
                    $errors["career.levels.{$level}.ability"] = 'Chaque caractéristique reçoit 0, 1 ou 2 points.';

                    return;
                }
                $sum += $amount;
            }
            if ($sum !== 2) {
                $errors["career.levels.{$level}.ability"] = 'Ce niveau donne exactement 2 points.';
            }

            return;
        }
        $traitId = (int) ($ability['trait_id'] ?? 0);
        if (! isset($traits[$traitId])) {
            $errors["career.levels.{$level}.ability"] = "Trait #{$traitId} introuvable.";

            return;
        }
        if ($traits[$traitId] !== true) {
            $errors["career.levels.{$level}.ability"] = 'Le trait de ce choix doit être un trait de personnage.';
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>|null  $specialization
     * @param  array<int, true>  $capabilityIds
     * @param  array<int, true>  $aptitudeIds
     * @param  array<int, true>  $languageIds
     * @param  array<int, bool>  $traits
     * @param  array<string, string>  $errors
     */
    private static function validateSpecialization(
        int $level,
        array $row,
        NpcCareer $career,
        ?array $specialization,
        array $capabilityIds,
        array $aptitudeIds,
        array $languageIds,
        array $traits,
        ?Breed $breed,
        array &$errors,
    ): void {
        $hasSpecChoices = isset($row['style']) || isset($row['capabilities']) || isset($row['aptitudes'])
            || isset($row['skills']) || isset($row['expertises']) || isset($row['languages'])
            || isset($row['tools']) || isset($row['instruments']) || isset($row['games'])
            || isset($row['jobs']) || isset($row['saves']) || isset($row['trait_id']);
        if (! $hasSpecChoices) {
            return;
        }
        if ($specialization === null) {
            $errors["career.levels.{$level}"] = 'Pas de spécialisation jouable : ces choix n’ont pas de menu.';

            return;
        }
        if (! NpcCareerRules::isSpecLevel($level)) {
            $errors["career.levels.{$level}"] = 'Ce niveau n’est pas un palier de spécialisation.';

            return;
        }

        $offer = $specialization['levels'][$level] ?? [];
        $style = $career->style();
        if ($level === 3 && isset($row['style'])) {
            $slugs = array_column($specialization['styles'] ?? [], 'slug');
            if (! in_array($row['style'], $slugs, true)) {
                $errors['career.levels.3.style'] = 'Style inconnu pour cette spécialisation.';
            }
        }

        $offeredCaps = self::offeredIds($offer['capabilities'] ?? [], $style);
        $imposed = self::imposedIds($offer['capabilities'] ?? []);
        foreach ($row['capabilities'] ?? [] as $id) {
            if (! isset($capabilityIds[$id])) {
                $errors["career.levels.{$level}.capabilities"] = "Capacité #{$id} introuvable.";
            } elseif (! isset($offeredCaps[$id])) {
                $errors["career.levels.{$level}.capabilities"] = 'Cette capacité n’est pas dans le menu du palier.';
            } elseif (isset($imposed[$id])) {
                $errors["career.levels.{$level}.capabilities"] = 'La signature est déjà donnée : elle ne se choisit pas.';
            }
        }
        $choiceCount = count($row['capabilities'] ?? []) + (isset($row['trait_id']) ? 1 : 0);
        $allowedChoices = max(0, (int) ($offer['capacity_pick'] ?? 0) - count($imposed));
        if ($choiceCount > $allowedChoices) {
            $errors["career.levels.{$level}.capabilities"] = "Ce palier propose {$allowedChoices} capacité(s) au choix.";
        }

        $offeredApts = self::offeredIds($offer['aptitudes'] ?? [], $style);
        foreach ($row['aptitudes'] ?? [] as $id) {
            if (! isset($aptitudeIds[$id])) {
                $errors["career.levels.{$level}.aptitudes"] = "Aptitude #{$id} introuvable.";
            } elseif ($offeredApts !== [] && ! isset($offeredApts[$id])) {
                $errors["career.levels.{$level}.aptitudes"] = 'Cette aptitude n’est pas dans le menu du palier.';
            }
        }
        if (count($row['aptitudes'] ?? []) > (int) ($offer['aptitude_pick'] ?? 0)) {
            $errors["career.levels.{$level}.aptitudes"] = 'Trop d’aptitudes pour ce palier.';
        }

        if (isset($row['trait_id'])) {
            if (! ($offer['trait_instead'] ?? false)) {
                $errors["career.levels.{$level}.trait_id"] = 'Ce palier ne permet pas de prendre un trait à la place d’une capacité.';
            }
            $traitId = (int) $row['trait_id'];
            if (! isset($traits[$traitId])) {
                $errors["career.levels.{$level}.trait_id"] = "Trait #{$traitId} introuvable.";
            } elseif ($traits[$traitId] !== true) {
                $errors["career.levels.{$level}.trait_id"] = 'Le trait qui remplace une capacité doit être un trait de personnage.';
            }
        }

        $skillPool = self::skillPool($offer, $style);
        foreach ($row['skills'] ?? [] as $column) {
            if (! NpcCareerRules::isSkillColumn($column)) {
                $errors["career.levels.{$level}.skills"] = 'Compétence inconnue.';
            } elseif ($skillPool !== [] && ! in_array($column, $skillPool, true)) {
                $errors["career.levels.{$level}.skills"] = 'Cette compétence n’est pas dans la liste du palier.';
            }
        }
        foreach ($row['expertises'] ?? [] as $column) {
            if (! ($offer['expertise'] ?? false)) {
                $errors["career.levels.{$level}.expertises"] = 'Pas d’expertise à ce palier.';
            } elseif (! self::skillMasteredBefore($career, $level, $column, $breed)) {
                $errors["career.levels.{$level}.expertises"] = 'L’expertise demande une compétence déjà maîtrisée.';
            } elseif (self::skillExpertBefore($career, $level, $column, $breed)) {
                $errors["career.levels.{$level}.expertises"] = 'Cette compétence est déjà experte.';
            }
        }
        if (($row['languages'] ?? []) !== [] && ! ($offer['languages_open'] ?? false)) {
            $errors["career.levels.{$level}.languages"] = 'Ce palier n’ouvre pas de langue.';
        }
        $languageSlots = self::slotsForStyle($offer['language_slots'] ?? [], $style);
        $chosenLanguages = array_values(array_filter(
            array_map('intval', $row['languages'] ?? []),
            static fn (int $id): bool => $id > 0,
        ));
        if ($languageSlots !== [] && count($chosenLanguages) > count($languageSlots)) {
            $errors["career.levels.{$level}.languages"] = 'Trop de langues pour ce palier.';
        }
        foreach ($chosenLanguages as $id) {
            if (! isset($languageIds[$id])) {
                $errors["career.levels.{$level}.languages"] = "Langue #{$id} introuvable.";
            }
        }
        foreach ($row['saves'] ?? [] as $column) {
            if (! NpcCareerRules::isSaveColumn($column)) {
                $errors["career.levels.{$level}.saves"] = 'Sauvegarde inconnue.';
            }
        }

        self::validateLabelPool($level, $row, $offer, $style, 'tools', $errors);
        self::validateLabelPool($level, $row, $offer, $style, 'instruments', $errors);
        self::validateLabelPool($level, $row, $offer, $style, 'games', $errors);
        self::validateLabelPool($level, $row, $offer, $style, 'jobs', $errors);

        $paidSkills = max(0, count($row['skills'] ?? []) - (int) ($offer['skill_pick'] ?? 0));
        $cost = $paidSkills
            + count($chosenLanguages)
            + count($row['tools'] ?? [])
            + count($row['instruments'] ?? [])
            + count($row['games'] ?? [])
            + (2 * count($row['jobs'] ?? []))
            + (2 * count($row['expertises'] ?? []));
        if ($level === 20) {
            $cost += 2 * count($row['capabilities'] ?? []);
            $cost += 2 * count($row['aptitudes'] ?? []);
            $cost += isset($row['trait_id']) ? 2 : 0;
        }
        $budget = (int) ($offer['points'] ?? 0);
        if ($cost > $budget) {
            $errors["career.levels.{$level}.points"] = "Budget dépassé ({$cost} / {$budget}).";
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, string>  $errors
     */
    private static function validateRowSize(int $level, array $row, array &$errors): void
    {
        foreach (['spells', 'capabilities', 'aptitudes', 'skills', 'expertises', 'languages', 'tools', 'instruments', 'games', 'jobs', 'saves', 'additions', 'removals'] as $key) {
            if (isset($row[$key]) && is_array($row[$key]) && count($row[$key]) > 24) {
                $errors["career.levels.{$level}.{$key}"] = 'Trop d’entrées pour ce niveau.';
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, string>  $errors
     */
    private static function validateStats(int $level, array $row, array &$errors): void
    {
        foreach ($row['stats'] ?? [] as $ability => $stat) {
            if (! is_array($stat)) {
                continue;
            }
            $value = (int) ($stat['value'] ?? 0);
            $mode = (string) ($stat['mode'] ?? '');
            if ($mode === 'forced' && ($value < 1 || $value > 30)) {
                $errors["career.levels.{$level}.stats.{$ability}"] = 'Un total forcé doit être entre 1 et 30.';
            }
            if ($mode === 'bonus' && ($value < -10 || $value > 10)) {
                $errors["career.levels.{$level}.stats.{$ability}"] = 'Un bonus ou malus doit être entre −10 et 10.';
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<int, true>  $spellIds
     * @param  array<int, true>  $capabilityIds
     * @param  array<int, true>  $aptitudeIds
     * @param  array<int, true>  $languageIds
     * @param  array<int, bool>  $traits
     * @param  array<string, string>  $errors
     */
    private static function validateAdditions(
        int $level,
        array $row,
        array $spellIds,
        array $capabilityIds,
        array $aptitudeIds,
        array $languageIds,
        array $traits,
        array &$errors,
    ): void {
        foreach ($row['additions'] ?? [] as $index => $addition) {
            $type = (string) ($addition['type'] ?? '');
            $key = "career.levels.{$level}.additions.{$index}";
            if (in_array($type, ['spell', 'creature_spell'], true) && ! isset($spellIds[(int) $addition['spell_id']])) {
                $errors[$key] = 'Sort introuvable.';
            }
            if ($type === 'capability' && ! isset($capabilityIds[(int) $addition['id']])) {
                $errors[$key] = 'Capacité introuvable.';
            }
            if ($type === 'aptitude' && ! isset($aptitudeIds[(int) $addition['id']])) {
                $errors[$key] = 'Aptitude introuvable.';
            }
            if ($type === 'language' && ! isset($languageIds[(int) $addition['id']])) {
                $errors[$key] = 'Langue introuvable.';
            }
            if ($type === 'trait' && ! isset($traits[(int) $addition['id']])) {
                $errors[$key] = 'Trait introuvable.';
            }
            if (in_array($type, ['skill', 'expertise'], true) && ! NpcCareerRules::isSkillColumn((string) $addition['column'])) {
                $errors[$key] = 'Compétence inconnue.';
            }
            if ($type === 'save' && ! NpcCareerRules::isSaveColumn((string) $addition['column'])) {
                $errors[$key] = 'Sauvegarde inconnue.';
            }
            if (in_array($type, ['tool', 'instrument', 'game', 'job'], true) && trim((string) ($addition['label'] ?? '')) === '') {
                $errors[$key] = 'Libellé de maîtrise manquant.';
            }
            if ($type === 'custom' && (trim((string) ($addition['label'] ?? '')) === '' || trim((string) ($addition['category'] ?? '')) === '')) {
                $errors[$key] = 'Catégorie ou nom de maîtrise manquant.';
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function slotsForStyle(mixed $slots, ?string $style): array
    {
        if (! is_array($slots)) {
            return [];
        }
        $out = [];
        foreach ($slots as $slot) {
            if (! is_array($slot)) {
                continue;
            }
            if (! NpcCareerRules::offerMatchesStyle($slot['style'] ?? null, $style)) {
                continue;
            }
            $out[] = $slot;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<int, true>  $capabilityIds
     * @param  array<string, string>  $errors
     */
    private static function validateRemovals(array $row, array $capabilityIds, array &$errors): void
    {
        foreach ($row['removals'] ?? [] as $removal) {
            if (($removal['type'] ?? '') === 'class_capability' && ! isset($capabilityIds[(int) ($removal['id'] ?? 0)])) {
                $errors['career.removals'] = 'Capacité de classe introuvable.';
            }
            if (($removal['type'] ?? '') === 'capability' && ! isset($capabilityIds[(int) ($removal['id'] ?? 0)])) {
                $errors['career.removals'] = 'Capacité introuvable.';
            }
            if (($removal['type'] ?? '') === 'skill' && ! NpcCareerRules::isSkillColumn((string) ($removal['column'] ?? ''))) {
                $errors['career.removals'] = 'Compétence inconnue.';
            }
            if (($removal['type'] ?? '') === 'save' && ! NpcCareerRules::isSaveColumn((string) ($removal['column'] ?? ''))) {
                $errors['career.removals'] = 'Sauvegarde inconnue.';
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $offer
     * @param  array<string, string>  $errors
     */
    private static function validateLabelPool(int $level, array $row, array $offer, ?string $style, string $kind, array &$errors): void
    {
        $pool = is_array($offer[$kind] ?? null) ? $offer[$kind] : [];
        $styleKey = 'style_'.$kind;
        if ($style === null) {
            foreach (is_array($offer[$styleKey] ?? null) ? $offer[$styleKey] : [] as $list) {
                if (is_array($list)) {
                    $pool = [...$pool, ...$list];
                }
            }
        } else {
            $extra = $offer[$styleKey][$style] ?? [];
            if (is_array($extra)) {
                $pool = [...$pool, ...$extra];
            }
        }
        $pool = array_values(array_unique(array_map(static fn (mixed $label): string => mb_strtolower(trim((string) $label)), $pool)));
        if ($pool === []) {
            return;
        }
        foreach ($row[$kind] ?? [] as $label) {
            if (! in_array(mb_strtolower(trim((string) $label)), $pool, true)) {
                $errors["career.levels.{$level}.{$kind}"] = 'Ce libellé n’est pas dans le menu du palier.';
            }
        }
    }

    private static function skillMasteredBefore(NpcCareer $career, int $level, string $column, ?Breed $breed): bool
    {
        if ($breed !== null && (int) ($breed->{$column} ?? 0) >= 1) {
            return true;
        }
        foreach ($career->levels() as $current => $row) {
            if ($current > $level) {
                continue;
            }
            if (in_array($column, $row['skills'] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    private static function skillExpertBefore(NpcCareer $career, int $level, string $column, ?Breed $breed): bool
    {
        if ($breed !== null && (int) ($breed->{$column} ?? 0) >= 2) {
            return true;
        }
        foreach ($career->levels() as $current => $row) {
            if ($current >= $level) {
                continue;
            }
            if (in_array($column, $row['expertises'] ?? [], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<array<string, mixed>>  $offers
     * @return array<int, true>
     */
    private static function offeredIds(array $offers, ?string $style): array
    {
        $ids = [];
        foreach ($offers as $offer) {
            $id = (int) ($offer['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            if (! NpcCareerRules::offerMatchesStyle($offer['style'] ?? null, $style)) {
                continue;
            }
            $ids[$id] = true;
        }

        return $ids;
    }

    /**
     * @param  list<array<string, mixed>>  $offers
     * @return array<int, true>
     */
    private static function imposedIds(array $offers): array
    {
        $ids = [];
        foreach ($offers as $offer) {
            if (($offer['imposed'] ?? false) === true && (int) ($offer['id'] ?? 0) > 0) {
                $ids[(int) $offer['id']] = true;
            }
        }

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $offer
     * @return list<string>
     */
    private static function skillPool(array $offer, ?string $style): array
    {
        $skills = is_array($offer['skills'] ?? null) ? $offer['skills'] : [];
        if ($style === null) {
            $extra = [];
            foreach (is_array($offer['style_skills'] ?? null) ? $offer['style_skills'] : [] as $list) {
                if (is_array($list)) {
                    $extra = [...$extra, ...$list];
                }
            }

            return array_values(array_unique([...$skills, ...$extra]));
        }
        $extra = $offer['style_skills'][$style] ?? [];

        return array_values(array_unique([...$skills, ...(is_array($extra) ? $extra : [])]));
    }

    /**
     * @return array{spells: list<int>, capabilities: list<int>, aptitudes: list<int>, languages: list<int>, traits: list<int>}
     */
    private static function collectIds(NpcCareer $career): array
    {
        $bag = ['spells' => [], 'capabilities' => [], 'aptitudes' => [], 'languages' => [], 'traits' => []];
        foreach ($career->levels() as $row) {
            foreach ($row['spells'] ?? [] as $spell) {
                $bag['spells'][] = (int) $spell['spell_id'];
            }
            foreach ($row['capabilities'] ?? [] as $id) {
                $bag['capabilities'][] = (int) $id;
            }
            foreach ($row['aptitudes'] ?? [] as $id) {
                $bag['aptitudes'][] = (int) $id;
            }
            foreach ($row['languages'] ?? [] as $id) {
                $bag['languages'][] = (int) $id;
            }
            if (isset($row['trait_id'])) {
                $bag['traits'][] = (int) $row['trait_id'];
            }
            if (($row['ability']['mode'] ?? '') === 'trait') {
                $bag['traits'][] = (int) $row['ability']['trait_id'];
            }
            foreach ($row['additions'] ?? [] as $addition) {
                $type = (string) ($addition['type'] ?? '');
                if (in_array($type, ['spell', 'creature_spell'], true)) {
                    $bag['spells'][] = (int) $addition['spell_id'];
                } elseif ($type === 'capability') {
                    $bag['capabilities'][] = (int) $addition['id'];
                } elseif ($type === 'aptitude') {
                    $bag['aptitudes'][] = (int) $addition['id'];
                } elseif ($type === 'language') {
                    $bag['languages'][] = (int) $addition['id'];
                } elseif ($type === 'trait') {
                    $bag['traits'][] = (int) $addition['id'];
                }
            }
            foreach ($row['removals'] ?? [] as $removal) {
                if (in_array($removal['type'] ?? '', ['class_capability', 'capability'], true)) {
                    $bag['capabilities'][] = (int) ($removal['id'] ?? 0);
                }
            }
        }

        return $bag;
    }

    /**
     * @param  class-string  $model
     * @param  list<int>  $ids
     * @return array<int, true>
     */
    private static function existingIds(string $model, array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }
        $found = [];
        foreach ($model::query()->whereIn('id', $ids)->pluck('id') as $id) {
            $found[(int) $id] = true;
        }

        return $found;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, bool>
     */
    private static function traits(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }
        $found = [];
        foreach (CreatureTrait::query()->whereIn('id', $ids)->get(['id', 'available_for_characters']) as $trait) {
            $found[(int) $trait->id] = (bool) $trait->available_for_characters;
        }

        return $found;
    }

    /**
     * @return array<string, list<int>>
     */
    private static function breedSlots(?int $breedId): array
    {
        if ($breedId === null) {
            return [];
        }
        $slots = [];
        $rows = BreedSpellPivot::query()
            ->where('breed_id', $breedId)
            ->get(['character_level', 'slot_index', 'spell_id']);
        foreach ($rows as $row) {
            $key = ((int) $row->character_level).':'.((int) $row->slot_index);
            $slots[$key][] = (int) $row->spell_id;
        }

        return $slots;
    }
}
