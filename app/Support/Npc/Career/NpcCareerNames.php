<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Models\Entity\Aptitude;
use App\Models\Entity\Capability;
use App\Models\Entity\CreatureTrait;
use App\Models\Entity\Language;
use App\Models\Entity\Spell;

/**
 * Ajoute les noms lisibles sur la fiche calculée (les choix ne gardent que des ids).
 *
 * @example $named = app(NpcCareerNames::class)->apply($presented)
 */
final class NpcCareerNames
{
    /**
     * @param  array<string, mixed>  $presented
     * @return array<string, mixed>
     */
    public function apply(array $presented): array
    {
        $presented['capabilities'] = $this->nameRows($presented['capabilities'] ?? [], Capability::class);
        $presented['aptitudes'] = $this->nameRows($presented['aptitudes'] ?? [], Aptitude::class);
        $presented['languages'] = $this->nameRows($presented['languages'] ?? [], Language::class);
        $presented['traits'] = $this->nameRows($presented['traits'] ?? [], CreatureTrait::class);
        $presented['class_spells'] = $this->nameSpellRows($presented['class_spells'] ?? []);
        $presented['creature_spells'] = $this->nameSpellRows($presented['creature_spells'] ?? []);
        $labels = array_flip(NpcCareerRules::SKILL_LABELS);
        foreach ($presented['skills'] ?? [] as $index => $skill) {
            $presented['skills'][$index]['name'] = $labels[$skill['column']] ?? $skill['column'];
        }
        foreach ($presented['saves'] ?? [] as $index => $save) {
            $column = (string) ($save['column'] ?? '');
            $presented['saves'][$index]['name'] = $this->saveLabel($column);
        }

        return $presented;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  class-string  $model
     * @return list<array<string, mixed>>
     */
    private function nameRows(array $rows, string $model): array
    {
        $ids = array_values(array_unique(array_map(static fn (array $row): int => (int) ($row['id'] ?? 0), $rows)));
        $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return $rows;
        }
        $names = $model::query()->whereIn('id', $ids)->pluck('name', 'id');
        foreach ($rows as $index => $row) {
            $rows[$index]['name'] = (string) ($names[(int) ($row['id'] ?? 0)] ?? '');
        }

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function nameSpellRows(array $rows): array
    {
        $ids = array_values(array_unique(array_map(static fn (array $row): int => (int) ($row['spell_id'] ?? 0), $rows)));
        $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return $rows;
        }
        $names = Spell::query()->whereIn('id', $ids)->pluck('name', 'id');
        foreach ($rows as $index => $row) {
            $rows[$index]['name'] = (string) ($names[(int) ($row['spell_id'] ?? 0)] ?? '');
        }

        return $rows;
    }

    private function saveLabel(string $column): string
    {
        foreach (NpcCareerRules::SAVE_BY_ABILITY as $label => $save) {
            if ($save === $column) {
                return 'Sauvegarde '.$label;
            }
        }

        return $column;
    }
}
