<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Models\Entity\Creature;
use App\Models\Entity\Npc;

/**
 * Score de carrière d’un PNJ, hors bonus de fiche.
 *
 * @example app(NpcCareerScoreBase::class)->scores($creature, 4) // ['strong' => 12, …]
 */
final class NpcCareerScoreBase
{
    public function __construct(
        private readonly NpcCareerApplier $applier,
        private readonly NpcCareerResolver $resolver,
    ) {}

    /**
     * Scores actifs au niveau demandé. Un score forcé par la carrière n’est pas renvoyé :
     * il est déjà écrit dans la colonne totale.
     *
     * @return array<string, int>
     */
    public function scores(Creature $creature, int $level): array
    {
        $npc = $creature->relationLoaded('npc')
            ? $creature->npc
            : $creature->npc()->first();
        if (! $npc instanceof Npc || ! is_array($npc->career)) {
            return [];
        }

        $presented = $this->resolver->present(
            NpcCareer::fromArray($npc->career),
            $this->applier->context($npc),
        );
        $active = $this->resolver->active($presented, $level);
        $scores = [];
        foreach ($active['scores'] ?? [] as $ability => $cell) {
            if (! is_string($ability) || ! is_array($cell) || ($cell['forced'] ?? false) === true) {
                continue;
            }
            $scores[$ability] = (int) ($cell['value'] ?? 8);
        }

        return $scores;
    }
}
