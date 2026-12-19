<?php

declare(strict_types=1);

namespace App\Services\Creature\Runtime;

use App\Models\Entity\Item;
use App\Models\Entity\Panoply;
use App\Services\Npc\NpcEquipmentSlotValidator;
use App\Support\Entity\KrosmozItemBonusDecoder;
use Illuminate\Support\Collection;

/**
 * Bonus de panoplie selon le nombre de pièces portables équipées.
 *
 * Un set incomplet accorde déjà les paliers atteints (2 pièces, 3 pièces…).
 * Les paliers s’additionnent. Le set n’a pas besoin d’être entier.
 *
 * @example
 *   (new CreaturePanoplyBonusAggregator())->aggregateTotals($creature->items);
 */
final class CreaturePanoplyBonusAggregator
{
    public function __construct(
        private readonly NpcEquipmentSlotValidator $slots = new NpcEquipmentSlotValidator,
        private readonly KrosmozItemBonusDecoder $decoder = new KrosmozItemBonusDecoder,
    ) {}

    /**
     * @param  Collection<int, Item>|\Illuminate\Database\Eloquent\Collection<int, Item>  $items
     * @return array<string, int>
     */
    public function aggregateTotals($items): array
    {
        $totals = [];
        $equipped = [];
        foreach ($items as $item) {
            if (! filter_var($item->pivot->equipped ?? true, FILTER_VALIDATE_BOOLEAN)) {
                continue;
            }
            $equipped[] = $item;
        }
        if ($equipped === []) {
            return [];
        }

        $equippedIds = array_map(static fn (Item $item): int => (int) $item->id, $equipped);
        $panoplies = [];
        foreach ($equipped as $item) {
            if (! $item->relationLoaded('panoplies')) {
                $item->load('panoplies.items.itemType');
            }
            foreach ($item->panoplies as $panoply) {
                $panoplies[(int) $panoply->id] = $panoply;
            }
        }

        foreach ($panoplies as $panoply) {
            if (! $panoply instanceof Panoply) {
                continue;
            }
            if (! $panoply->relationLoaded('items')) {
                $panoply->load('items.itemType');
            }
            $wornCount = 0;
            foreach ($panoply->items as $piece) {
                if ($this->slots->slotForItem($piece) === null) {
                    continue;
                }
                if (in_array((int) $piece->id, $equippedIds, true)) {
                    $wornCount++;
                }
            }
            if ($wornCount === 0) {
                continue;
            }
            foreach ($this->tiers($panoply->bonus) as $pieceCount => $stats) {
                if ($pieceCount > $wornCount) {
                    continue;
                }
                foreach ($stats as $key => $value) {
                    $k = (string) $key;
                    $totals[$k] = ($totals[$k] ?? 0) + (int) round($value);
                }
            }
        }

        return $totals;
    }

    /**
     * @return array<int, array<string, float>>
     */
    private function tiers(mixed $bonus): array
    {
        if (is_string($bonus)) {
            $decoded = json_decode($bonus, true);
        } elseif (is_array($bonus)) {
            $decoded = $bonus;
        } else {
            return [];
        }
        if (! is_array($decoded)) {
            return [];
        }

        $out = [];
        foreach ($decoded as $count => $stats) {
            if (! is_numeric($count) || ! is_array($stats)) {
                continue;
            }
            $out[(int) $count] = $this->decoder->decodePayload($stats);
        }

        return $out;
    }
}
