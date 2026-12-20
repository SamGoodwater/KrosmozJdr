<?php

declare(strict_types=1);

namespace App\Support\Entity;

/**
 * Clé courte d’un bonus d’équipement (`failure_hit_creature` → `failure_hit`).
 *
 * @example
 *   KrosmozEquipmentBonusKey::canonicalShort('failure_hit_object'); // 'failure_hit'
 */
final class KrosmozEquipmentBonusKey
{
    /**
     * Retire les suffixes de groupe objet / créature.
     *
     * Les clés consommable (`soin_consumable`) restent intactes.
     *
     * @example KrosmozEquipmentBonusKey::canonicalShort('strength_creature') // 'strength'
     */
    public static function canonicalShort(string $key): string
    {
        $key = trim($key);
        foreach (['_object', '_creature'] as $suffix) {
            if (str_ends_with($key, $suffix) && strlen($key) > strlen($suffix)) {
                return substr($key, 0, -strlen($suffix));
            }
        }

        return $key;
    }
}
