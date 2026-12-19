<?php

declare(strict_types=1);

namespace App\Services\Creature;

use App\Models\Entity\Creature;
use App\Models\Entity\Item;
use App\Models\Entity\Npc;
use App\Models\Entity\Panoply;
use App\Services\Npc\NpcEquipmentSlotValidator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Inventaire d’équipement d’une créature : possédé, porté, panoplies complètes.
 *
 * @example app(CreatureEquipmentKit::class)->equip($creature, $item)
 */
final class CreatureEquipmentKit
{
    public function __construct(
        private readonly NpcEquipmentSlotValidator $slots = new NpcEquipmentSlotValidator,
    ) {}

    /**
     * Ajoute l’objet à l’inventaire sans le porter.
     */
    public function possess(Creature $creature, Item $item): void
    {
        $item->loadMissing('itemType');
        if ($creature->items()->whereKey($item->id)->exists()) {
            return;
        }
        $creature->items()->attach($item->id, [
            'quantity' => 1,
            'equipped' => false,
            'slot' => null,
            'slot_index' => 0,
        ]);
    }

    /**
     * Porte l’objet. S’il n’est pas encore possédé, il l’est d’abord.
     * Un emplacement à plusieurs index (anneau, Dofus) déjà plein demande `$slotIndex` pour remplacer.
     *
     * @throws ValidationException
     */
    public function equip(Creature $creature, Item $item, ?int $slotIndex = null): void
    {
        $item->loadMissing('itemType');
        $slot = $this->slots->slotForItem($item);
        if ($slot === null) {
            throw ValidationException::withMessages([
                'items' => sprintf('« %s » n’est pas un équipement portable.', $item->name ?: '#'.$item->id),
            ]);
        }

        $this->possess($creature, $item);
        $creature->unsetRelation('items');
        $creature->load(['items.itemType']);

        $occupied = $this->equippedInSlot($creature, $slot);
        $max = $this->slots->slotCapacity($slot);
        $targetIndex = $slotIndex;
        if ($targetIndex === null) {
            $free = [];
            for ($i = 0; $i < $max; $i++) {
                if (! $occupied->contains(fn (Item $worn): bool => (int) ($worn->pivot->slot_index ?? 0) === $i)) {
                    $free[] = $i;
                }
            }
            if ($free !== []) {
                $targetIndex = $free[0];
            } elseif ($max === 1) {
                $targetIndex = 0;
            } else {
                throw ValidationException::withMessages([
                    'items' => $this->slots->fullSlotMessage($slot),
                ]);
            }
        }
        if ($targetIndex < 0 || $targetIndex >= $max) {
            throw ValidationException::withMessages([
                'items' => 'Emplacement invalide.',
            ]);
        }

        foreach ($occupied as $worn) {
            if ((int) $worn->id === (int) $item->id) {
                continue;
            }
            if ((int) ($worn->pivot->slot_index ?? 0) === $targetIndex) {
                $this->unequip($creature, $worn);
            }
        }

        $creature->items()->updateExistingPivot($item->id, [
            'equipped' => true,
            'slot' => $slot,
            'slot_index' => $targetIndex,
        ]);
        $creature->unsetRelation('items');
    }

    /**
     * Retire l’objet de l’emplacement ; il reste dans l’inventaire.
     */
    public function unequip(Creature $creature, Item $item): void
    {
        if (! $creature->items()->whereKey($item->id)->exists()) {
            return;
        }
        $creature->items()->updateExistingPivot($item->id, [
            'equipped' => false,
            'slot' => null,
            'slot_index' => 0,
        ]);
        $creature->unsetRelation('items');
    }

    /**
     * Retire l’objet de l’inventaire.
     */
    public function remove(Creature $creature, Item $item): void
    {
        $creature->items()->detach($item->id);
        $creature->unsetRelation('items');
    }

    /**
     * Ajuste la quantité d’une pièce déjà possédée.
     *
     * @throws ValidationException
     *
     * @example
     * $kit->setQuantity($creature, $item, 3);
     */
    public function setQuantity(Creature $creature, Item $item, int $quantity): void
    {
        if ($quantity < 1 || $quantity > 9999) {
            throw ValidationException::withMessages([
                'quantity' => 'La quantité doit être comprise entre 1 et 9999.',
            ]);
        }
        if (! $creature->items()->whereKey($item->id)->exists()) {
            throw ValidationException::withMessages([
                'items' => 'Cette pièce n’est pas dans l’inventaire.',
            ]);
        }
        $creature->items()->updateExistingPivot($item->id, [
            'quantity' => $quantity,
        ]);
        $creature->unsetRelation('items');
    }

    /**
     * Remplace le kit porté (comportement historique de `updateItems`).
     * Les objets absents de la liste restent possédés, simplement décochés.
     *
     * @param  list<int>  $itemIds
     *
     * @throws ValidationException
     */
    public function replaceWornKit(Creature $creature, array $itemIds, bool $requireSlots = true): void
    {
        $items = Item::query()->with('itemType')->whereIn('id', $itemIds)->get();
        if ($requireSlots) {
            $this->slots->assertWornKit($items);
        }

        $creature->load(['items.itemType']);
        foreach ($creature->items as $owned) {
            if (! in_array((int) $owned->id, $itemIds, true)) {
                $this->unequip($creature, $owned);
            }
        }
        foreach ($items as $item) {
            if ($this->slots->slotForItem($item) !== null) {
                $this->equip($creature, $item);

                continue;
            }
            $this->possess($creature, $item);
            $creature->items()->updateExistingPivot($item->id, [
                'equipped' => true,
                'slot' => null,
                'slot_index' => 0,
            ]);
            $creature->unsetRelation('items');
        }
    }

    /**
     * Ajoute toutes les pièces de la panoplie et les porte, en remplaçant les emplacements pris.
     *
     * @throws ValidationException
     */
    public function applyPanoply(Creature $creature, Panoply $panoply): void
    {
        $panoply->loadMissing(['items.itemType']);
        if ($panoply->items->isEmpty()) {
            throw ValidationException::withMessages([
                'panoplies' => sprintf('La panoplie « %s » n’a aucune pièce.', $panoply->name ?: '#'.$panoply->id),
            ]);
        }

        $equippedAny = false;
        /** @var array<string, int> $cursors */
        $cursors = [];
        foreach ($panoply->items as $piece) {
            $this->possess($creature, $piece);
            $slot = $this->slots->slotForItem($piece);
            if ($slot === null) {
                continue;
            }
            $max = $this->slots->slotCapacity($slot);
            $index = 0;
            if ($max > 1) {
                $cursor = $cursors[$slot] ?? 0;
                if ($cursor >= $max) {
                    continue;
                }
                $index = $cursor;
                $cursors[$slot] = $cursor + 1;
            }
            $this->equip($creature, $piece, $index);
            $equippedAny = true;
        }

        if (! $equippedAny) {
            throw ValidationException::withMessages([
                'panoplies' => sprintf(
                    'Aucune pièce de « %s » n’est un équipement portable.',
                    $panoply->name ?: '#'.$panoply->id
                ),
            ]);
        }
    }

    /**
     * Relie les panoplies dont toutes les pièces portables sont équipées.
     * Les ensembles déjà associés restent liés même s’ils sont incomplets.
     */
    public function syncNpcPanoplies(Npc $npc): void
    {
        $creature = $npc->creature;
        if ($creature === null) {
            return;
        }
        $creature->loadMissing(['items.itemType', 'items.panoplies']);
        $equippedIds = $creature->items
            ->filter(fn (Item $item): bool => filter_var($item->pivot->equipped ?? false, FILTER_VALIDATE_BOOLEAN))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $candidates = Panoply::query()
            ->whereHas('items', fn ($q) => $q->whereIn('items.id', $equippedIds === [] ? [0] : $equippedIds))
            ->with(['items.itemType'])
            ->get();
        foreach ($candidates as $panoply) {
            if (! $this->panoplyIsComplete($panoply, $equippedIds)) {
                continue;
            }
            if (! $npc->panoplies()->whereKey($panoply->id)->exists()) {
                $npc->panoplies()->attach($panoply->id);
            }
        }
    }

    /**
     * @param  list<int>  $equippedIds
     */
    public function panoplyIsComplete(Panoply $panoply, array $equippedIds): bool
    {
        $needed = [];
        foreach ($panoply->items as $piece) {
            if ($this->slots->slotForItem($piece) === null) {
                continue;
            }
            $needed[] = (int) $piece->id;
        }
        if ($needed === []) {
            return false;
        }

        return array_diff($needed, $equippedIds) === [];
    }

    /**
     * @return Collection<int, Item>
     */
    private function equippedInSlot(Creature $creature, string $slot): Collection
    {
        return $creature->items
            ->filter(function (Item $item) use ($slot): bool {
                return filter_var($item->pivot->equipped ?? false, FILTER_VALIDATE_BOOLEAN)
                    && (string) ($item->pivot->slot ?? '') === $slot;
            })
            ->values();
    }
}
