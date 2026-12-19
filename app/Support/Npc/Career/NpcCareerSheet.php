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
    ) {}

    /**
     * @return array{presented: array<string, mixed>, active: array<string, mixed>}|null
     */
    public function forNpc(Npc $npc, ?User $viewer, bool $revealHidden = false): ?array
    {
        if (! is_array($npc->career)) {
            return null;
        }

        $presented = $this->names->apply(
            $this->resolver->present(
                NpcCareer::fromArray($npc->career),
                $this->applier->context($npc),
            ),
            $viewer,
            $revealHidden,
        );
        $level = (int) ($npc->creature?->level ?? 1);

        return [
            'presented' => $presented,
            'active' => $this->resolver->active($presented, $level > 0 ? $level : 1),
        ];
    }

    /**
     * @param  iterable<int, Npc>  $npcs
     * @return array<int, array{presented: array<string, mixed>, active: array<string, mixed>}|null>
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
                'specialization.capabilities',
                'specialization.aptitudes',
            ]);
            $sheets[(int) $npc->id] = $this->forNpc($npc, $viewer, $revealHidden);
        }

        return $sheets;
    }
}
