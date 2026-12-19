<?php

declare(strict_types=1);

namespace App\Services\Npc;

use App\Models\Entity\Item;
use App\Models\Entity\Npc;
use App\Models\Entity\Panoply;
use App\Services\Creature\CreatureEquipmentKit;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Équipe un PNJ avec les pièces portables d’une panoplie (remplit les emplacements).
 *
 * @example
 *   $equipper->equip($npc, $panoply);
 */
final class NpcPanoplyEquipper
{
    public function __construct(
        private readonly NpcEquipmentSlotValidator $slotValidator = new NpcEquipmentSlotValidator,
        private readonly CreatureEquipmentKit $kit = new CreatureEquipmentKit,
    ) {}

    /**
     * Associe la panoplie si besoin, pose les pièces et conserve l’inventaire hors set.
     *
     * Les objets déjà portés sur un emplacement remplacé restent possédés, décochés.
     *
     * @return array{equipped_count: int, kept_count: int, skipped_count: int}
     *
     * @throws ValidationException
     */
    public function equip(Npc $npc, Panoply $panoply): array
    {
        $creature = $npc->creature;
        if ($creature === null) {
            throw ValidationException::withMessages([
                'panoplies' => 'Ce PNJ n’a pas de créature associée.',
            ]);
        }

        $panoply->loadMissing(['items.itemType']);
        $panoplyPieces = $panoply->items;
        if ($panoplyPieces->isEmpty()) {
            throw ValidationException::withMessages([
                'panoplies' => sprintf('La panoplie « %s » n’a aucune pièce.', $panoply->name ?: '#'.$panoply->id),
            ]);
        }

        $fromPanoply = $this->pickPiecesPerSlot($panoplyPieces);
        if ($fromPanoply->isEmpty()) {
            throw ValidationException::withMessages([
                'panoplies' => sprintf(
                    'Aucune pièce de « %s » n’est un équipement portable pour un PNJ.',
                    $panoply->name ?: '#'.$panoply->id
                ),
            ]);
        }

        $skippedCount = $panoplyPieces->count() - $fromPanoply->count();

        $creature->loadMissing(['items.itemType']);
        $slotsTakenByPanoply = [];
        foreach ($fromPanoply as $item) {
            $slot = $this->slotValidator->slotForItem($item);
            if ($slot !== null) {
                $slotsTakenByPanoply[$slot] = true;
            }
        }

        $kept = $creature->items->filter(function (Item $item) use ($slotsTakenByPanoply): bool {
            if (! filter_var($item->pivot->equipped ?? false, FILTER_VALIDATE_BOOLEAN)) {
                return false;
            }
            $slot = $this->slotValidator->slotForItem($item);
            if ($slot === null) {
                return true;
            }

            return ! isset($slotsTakenByPanoply[$slot]);
        });

        $this->kit->applyPanoply($creature, $panoply);
        $this->kit->syncNpcPanoplies($npc);

        if (! $npc->panoplies()->whereKey($panoply->id)->exists()) {
            $npc->panoplies()->attach($panoply->id);
        }

        return [
            'equipped_count' => $fromPanoply->count(),
            'kept_count' => $kept->count(),
            'skipped_count' => max(0, $skippedCount),
        ];
    }

    /**
     * @param  Collection<int, Item>|\Illuminate\Database\Eloquent\Collection<int, Item>  $items
     * @return Collection<int, Item>
     */
    private function pickPiecesPerSlot($items): Collection
    {
        /** @var array<string, list<Item>> $bySlot */
        $bySlot = [];
        foreach ($items as $item) {
            $slot = $this->slotValidator->slotForItem($item);
            if ($slot === null) {
                continue;
            }
            $bySlot[$slot] ??= [];
            $bySlot[$slot][] = $item;
        }

        $picked = collect();
        foreach ($bySlot as $slot => $slotItems) {
            $max = $this->slotValidator->slotCapacity($slot);
            foreach (array_slice($slotItems, 0, $max) as $item) {
                $picked->push($item);
            }
        }

        return $picked->unique('id')->values();
    }
}
