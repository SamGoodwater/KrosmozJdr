<?php

declare(strict_types=1);

namespace App\Services\Npc;

use App\Models\Entity\Item;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Vérifie qu’un kit d’équipement respecte les emplacements portables.
 *
 * Un objet par emplacement, deux anneaux, six Dofus ou trophées.
 * Monture et familier restent hors kit (emplacements en chantier).
 *
 * @example
 *   $validator->assertWornKit($items);
 *   $validator->slotCapacity(NpcEquipmentSlotValidator::SLOT_DOFUS); // 6
 */
final class NpcEquipmentSlotValidator
{
    public const SLOT_AMULET = 'amulet';

    public const SLOT_RING = 'ring';

    public const SLOT_BELT = 'belt';

    public const SLOT_BOOTS = 'boots';

    public const SLOT_HAT = 'hat';

    public const SLOT_CAPE = 'cape';

    public const SLOT_SHIELD = 'shield';

    public const SLOT_WEAPON = 'weapon';

    public const SLOT_DOFUS = 'dofus';

    /** @var array<int, string> dofusdb_type_id → slot */
    public const DOFUSDB_TYPE_TO_SLOT = [
        1 => self::SLOT_AMULET,
        9 => self::SLOT_RING,
        10 => self::SLOT_BELT,
        11 => self::SLOT_BOOTS,
        16 => self::SLOT_HAT,
        17 => self::SLOT_CAPE,
        23 => self::SLOT_DOFUS,
        82 => self::SLOT_SHIELD,
        151 => self::SLOT_DOFUS,
        2 => self::SLOT_WEAPON,
        3 => self::SLOT_WEAPON,
        4 => self::SLOT_WEAPON,
        5 => self::SLOT_WEAPON,
        6 => self::SLOT_WEAPON,
        7 => self::SLOT_WEAPON,
        8 => self::SLOT_WEAPON,
        19 => self::SLOT_WEAPON,
        21 => self::SLOT_WEAPON,
        22 => self::SLOT_WEAPON,
        114 => self::SLOT_WEAPON,
        271 => self::SLOT_WEAPON,
    ];

    /** @var array<string, string> */
    public const SLOT_LABELS = [
        self::SLOT_AMULET => 'amulette',
        self::SLOT_RING => 'anneau',
        self::SLOT_BELT => 'ceinture',
        self::SLOT_BOOTS => 'bottes',
        self::SLOT_HAT => 'chapeau',
        self::SLOT_CAPE => 'cape',
        self::SLOT_SHIELD => 'bouclier',
        self::SLOT_WEAPON => 'arme',
        self::SLOT_DOFUS => 'Dofus',
    ];

    /**
     * Nombre de pièces simultanées pour un emplacement.
     *
     * @example
     * $validator->slotCapacity('ring'); // 2
     */
    public function slotCapacity(string $slot): int
    {
        return match ($slot) {
            self::SLOT_RING => 2,
            self::SLOT_DOFUS => 6,
            default => 1,
        };
    }

    /**
     * Emplacement à index multiples (anneau, Dofus / trophée).
     */
    public function slotUsesIndex(string $slot): bool
    {
        return $this->slotCapacity($slot) > 1;
    }

    /**
     * @param  Collection<int, Item>|\Illuminate\Database\Eloquent\Collection<int, Item>  $items
     *
     * @throws ValidationException
     */
    public function assertWornKit($items): void
    {
        $counts = [];
        foreach ($items as $item) {
            $typeId = $item->itemType?->dofusdb_type_id;
            if ($typeId === null) {
                throw ValidationException::withMessages([
                    'items' => sprintf(
                        '« %s » n’est pas un équipement de kit PNJ (type DofusDB inconnu).',
                        $item->name ?: '#'.$item->id
                    ),
                ]);
            }
            $slot = self::DOFUSDB_TYPE_TO_SLOT[(int) $typeId] ?? null;
            if ($slot === null) {
                throw ValidationException::withMessages([
                    'items' => sprintf(
                        '« %s » n’est pas un équipement portable pour un PNJ.',
                        $item->name ?: '#'.$item->id
                    ),
                ]);
            }
            $counts[$slot] = ($counts[$slot] ?? 0) + 1;
            $max = $this->slotCapacity($slot);
            if ($counts[$slot] > $max) {
                throw ValidationException::withMessages([
                    'items' => $this->capacityMessage($slot),
                ]);
            }
        }
    }

    /**
     * Même contrôle que `assertWornKit`, en liste d’erreurs (pipeline IA).
     *
     * @param  Collection<int, Item>|\Illuminate\Database\Eloquent\Collection<int, Item>  $items
     * @return list<string>
     */
    public function errorsForWornKit($items): array
    {
        try {
            $this->assertWornKit($items);
        } catch (ValidationException $exception) {
            $out = [];
            foreach ($exception->errors() as $messages) {
                foreach ($messages as $message) {
                    if (is_string($message) && $message !== '') {
                        $out[] = $message;
                    }
                }
            }

            return $out;
        }

        return [];
    }

    /**
     * Emplacement de kit pour un objet (null si non portable PNJ).
     */
    public function slotForItem(Item $item): ?string
    {
        $typeId = $item->itemType?->dofusdb_type_id;

        return $this->slotForTypeId($typeId !== null ? (int) $typeId : null);
    }

    /**
     * Emplacement de kit pour un type DofusDB (null si non portable).
     */
    public function slotForTypeId(?int $typeId): ?string
    {
        if ($typeId === null) {
            return null;
        }

        return self::DOFUSDB_TYPE_TO_SLOT[$typeId] ?? null;
    }

    /**
     * Message quand tous les index d’un emplacement sont pris.
     */
    public function fullSlotMessage(string $slot): string
    {
        return match ($slot) {
            self::SLOT_RING => 'Les deux anneaux sont pris : indique lequel remplacer.',
            self::SLOT_DOFUS => 'Les six emplacements Dofus sont pris : indique lequel remplacer.',
            default => 'Emplacement déjà pris.',
        };
    }

    /**
     * Message de dépassement pour un kit porté.
     */
    private function capacityMessage(string $slot): string
    {
        if ($slot === self::SLOT_RING) {
            return 'Un PNJ ne peut porter que deux anneaux.';
        }
        if ($slot === self::SLOT_DOFUS) {
            return 'Un PNJ ne peut porter que six Dofus ou trophées.';
        }
        $label = self::SLOT_LABELS[$slot] ?? $slot;

        return sprintf('Un PNJ ne peut porter qu’un seul emplacement « %s ».', $label);
    }
}
