<?php

declare(strict_types=1);

namespace App\Services\Creature\Runtime;

use App\Models\Entity\Creature;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerApplier;
use App\Support\Npc\Career\NpcCareerResolver;
use App\Support\Npc\NpcSheetMastery;
use App\Support\Profile\ProfileMasteryColumns;

/**
 * Résout les variables `[X_mastery_profile]` pour les formules créature.
 *
 * Monstre : valeur de la fiche Monster.
 * PNJ : maîtrises de la carrière active, ou max(classe, spécialisation) si la carrière n’est pas encore posée.
 */
final class ProfileMasteryResolver
{
    /**
     * @param  int|null  $level  Niveau lu ; à défaut, le niveau stocké de la créature
     * @return array<string, int> clé caractéristique (ex. acrobatics_mastery_profile) → palier
     */
    public function resolveForCreature(Creature $creature, ?int $level = null): array
    {
        $out = [];
        foreach (ProfileMasteryColumns::all() as $column) {
            $out[$column.'_profile'] = 0;
        }

        $monster = $creature->relationLoaded('monster')
            ? $creature->monster
            : $creature->monster()->first();
        if ($monster instanceof Monster) {
            foreach (ProfileMasteryColumns::all() as $column) {
                $out[$column.'_profile'] = $this->clamp($column, (int) ($monster->{$column} ?? 0));
            }

            return $out;
        }

        $npc = $creature->relationLoaded('npc')
            ? $creature->npc
            : $creature->npc()->first();
        if (! $npc instanceof Npc) {
            return $out;
        }

        if (is_array($npc->career)) {
            $resolver = app(NpcCareerResolver::class);
            $presented = $resolver->present(
                NpcCareer::fromArray($npc->career),
                app(NpcCareerApplier::class)->context($npc),
            );
            $resolvedLevel = $level ?? app(NpcCareerApplier::class)->projectionLevel($npc);
            $active = $resolver->active($presented, $resolvedLevel > 0 ? $resolvedLevel : 1);
            foreach ($active['mastery_profile'] as $column => $tier) {
                $out[$column.'_profile'] = $this->clamp((string) $column, (int) $tier);
            }

            return $this->applySheetMastery($npc, $out);
        }

        $npc->loadMissing(['breed', 'specialization']);
        foreach (ProfileMasteryColumns::all() as $column) {
            $breedVal = $npc->breed !== null ? (int) ($npc->breed->{$column} ?? 0) : 0;
            $specVal = $npc->specialization !== null ? (int) ($npc->specialization->{$column} ?? 0) : 0;
            $out[$column.'_profile'] = $this->clamp($column, max($breedVal, $specVal));
        }

        return $this->applySheetMastery($npc, $out);
    }

    /**
     * Un écart de fiche remplace le palier de carrière.
     *
     * @param  array<string, int>  $profile
     * @return array<string, int>
     */
    private function applySheetMastery(Npc $npc, array $profile): array
    {
        foreach (NpcSheetMastery::map($npc) as $column => $rank) {
            $profile[$column.'_profile'] = $this->clamp($column, $rank);
        }

        return $profile;
    }

    private function clamp(string $column, int $value): int
    {
        return max(0, min(ProfileMasteryColumns::maxFor($column), $value));
    }
}
