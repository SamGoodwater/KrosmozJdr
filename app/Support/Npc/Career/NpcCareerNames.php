<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Models\Concerns\VisibleToViewer;
use App\Models\Entity\Aptitude;
use App\Models\Entity\Capability;
use App\Models\Entity\CreatureTrait;
use App\Models\Entity\Language;
use App\Models\Entity\Spell;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Ajoute les noms lisibles sur la fiche calculée (les choix ne gardent que des ids).
 *
 * Un lecteur qui n’édite pas ne voit pas le nom d’une fiche brouillon liée dans le sac.
 *
 * @example $named = app(NpcCareerNames::class)->apply($presented, $viewer)
 */
final class NpcCareerNames
{
    /**
     * @param  array<string, mixed>  $presented
     * @return array<string, mixed>
     */
    public function apply(array $presented, ?User $viewer = null, bool $revealHidden = false): array
    {
        $presented['capabilities'] = $this->nameRows($presented['capabilities'] ?? [], Capability::class, $viewer, $revealHidden);
        $presented['aptitudes'] = $this->nameRows($presented['aptitudes'] ?? [], Aptitude::class, $viewer, $revealHidden);
        $presented['languages'] = $this->nameRows($presented['languages'] ?? [], Language::class, $viewer, $revealHidden);
        $presented['traits'] = $this->nameRows($presented['traits'] ?? [], CreatureTrait::class, $viewer, $revealHidden);
        $presented['class_spells'] = $this->nameSpellRows($presented['class_spells'] ?? [], $viewer, $revealHidden);
        $presented['creature_spells'] = $this->nameSpellRows($presented['creature_spells'] ?? [], $viewer, $revealHidden);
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
     * @param  class-string<Model>  $model
     * @return list<array<string, mixed>>
     */
    private function nameRows(array $rows, string $model, ?User $viewer, bool $revealHidden): array
    {
        $ids = array_values(array_unique(array_map(static fn (array $row): int => (int) ($row['id'] ?? 0), $rows)));
        $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return $rows;
        }
        $query = $model::query()->whereIn('id', $ids);
        if (! $revealHidden && in_array(VisibleToViewer::class, class_uses_recursive($model), true)) {
            $query->visibleToUser($viewer);
        }
        $names = $query->pluck('name', 'id');
        $kept = [];
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0 && ! isset($names[$id])) {
                continue;
            }
            $row['name'] = (string) ($names[$id] ?? '');
            $kept[] = $row;
        }

        return $kept;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function nameSpellRows(array $rows, ?User $viewer, bool $revealHidden): array
    {
        $ids = array_values(array_unique(array_map(static fn (array $row): int => (int) ($row['spell_id'] ?? 0), $rows)));
        $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return $rows;
        }
        $query = Spell::query()->whereIn('id', $ids);
        if (! $revealHidden) {
            $query->visibleToUser($viewer);
        }
        $names = $query->pluck('name', 'id');
        $kept = [];
        foreach ($rows as $row) {
            $spellId = (int) ($row['spell_id'] ?? 0);
            if ($spellId > 0 && ! isset($names[$spellId])) {
                continue;
            }
            $row['name'] = (string) ($names[$spellId] ?? '');
            $kept[] = $row;
        }

        return $kept;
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
