<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Models\Entity\Npc;
use App\Models\User;

/**
 * Fiche calculée d’une carrière, avec les noms filtrés selon le lecteur.
 *
 * @example app(NpcCareerSheet::class)->forNpc($npc, $request->user(), revealHidden: true)
 */
final class NpcCareerSheet
{
    public function __construct(
        private readonly NpcCareerResolver $resolver,
        private readonly NpcCareerApplier $applier,
        private readonly NpcCareerNames $names,
        private readonly NpcMasterySheet $masteries,
    ) {}

    /**
     * @return array{presented: array<string, mixed>, active: array<string, mixed>, masteries: array<string, mixed>}
     */
    public function forNpc(Npc $npc, ?User $viewer, bool $revealHidden = false): ?array
    {
        $career = is_array($npc->career)
            ? NpcCareer::fromArray($npc->career)
            : NpcCareer::empty();
        $presented = $this->names->apply(
            $this->resolver->present(
                $career,
                $this->applier->context($npc),
            ),
            $viewer,
            $revealHidden,
        );
        $level = (int) ($npc->creature?->level ?? 1);
        $level = $level > 0 ? $level : 1;

        return [
            'presented' => $presented,
            'active' => $this->resolver->active($presented, $level),
            'masteries' => $this->masteries->forNpc($npc, $career, $presented, $level),
        ];
    }

    /**
     * @param  iterable<int, Npc>  $npcs
     * @return array<int, array{presented: array<string, mixed>, active: array<string, mixed>, masteries: array<string, mixed>}>
     */
    public function forMany(iterable $npcs, ?User $viewer, bool $revealHidden = false): array
    {
        $sheets = [];
        foreach ($npcs as $npc) {
            if (! $npc instanceof Npc) {
                continue;
            }
            $npc->loadMissing([
                'creature',
                'breed.capabilities',
                'breed.languages',
                'specialization.capabilities',
                'specialization.aptitudes',
            ]);
            $sheets[(int) $npc->id] = $this->forNpc($npc, $viewer, $revealHidden);
        }

        return $sheets;
    }
}
