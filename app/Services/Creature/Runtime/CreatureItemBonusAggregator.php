<?php

declare(strict_types=1);

namespace App\Services\Creature\Runtime;

use App\Models\Entity\Item;
use App\Support\Entity\KrosmozItemBonusDecoder;
use Illuminate\Support\Collection;

/**
 * Agrège les bonus JSON des objets liés à une créature (quantités prises en compte).
 *
 * @example
 *   $agg = new CreatureItemBonusAggregator();
 *   $totals = $agg->aggregateTotals($creature->items);
 *   $lines = $agg->aggregatePerItemLines($creature->items);
 */
final class CreatureItemBonusAggregator
{
    public function __construct(
        private readonly KrosmozItemBonusDecoder $decoder = new KrosmozItemBonusDecoder,
    ) {}

    /**
     * Somme par clé courte (ex. strength, athletics) — même convention que ItemEffectsToBonusConverter.
     *
     * @param  Collection<int, Item>|\Illuminate\Database\Eloquent\Collection<int, Item>  $items
     * @param  int|null  $creatureLevel  Si renseigné, ignore les objets d’un niveau supérieur
     * @return array<string, int>
     */
    public function aggregateTotals($items, ?int $creatureLevel = null): array
    {
        $totals = [];
        foreach ($items as $item) {
            if (! $this->isEquipped($item) || ! $this->appliesAtCreatureLevel($item, $creatureLevel)) {
                continue;
            }
            $qty = (int) ($item->pivot->quantity ?? 1);
            if ($qty < 1) {
                $qty = 1;
            }
            $decoded = $this->decodeItemBonuses($item);
            foreach ($decoded as $key => $val) {
                $k = (string) $key;
                $totals[$k] = ($totals[$k] ?? 0) + (int) round($val * $qty);
            }
        }

        return $totals;
    }

    /**
     * Détail par objet (pour décomposition UI).
     *
     * @param  Collection<int, Item>|\Illuminate\Database\Eloquent\Collection<int, Item>  $items
     * @return list<array{item_id: int, name: string, quantity: int, required_level: int, bonuses: array<string, int>}>
     */
    public function aggregatePerItemLines($items): array
    {
        $lines = [];
        foreach ($items as $item) {
            if (! $this->isEquipped($item)) {
                continue;
            }
            $qty = (int) ($item->pivot->quantity ?? 1);
            if ($qty < 1) {
                $qty = 1;
            }
            $decoded = $this->decodeItemBonuses($item);
            if ($decoded === []) {
                continue;
            }
            $scaled = [];
            foreach ($decoded as $k => $v) {
                $scaled[(string) $k] = (int) round($v * $qty);
            }
            $lines[] = [
                'item_id' => (int) $item->id,
                'name' => (string) $item->name,
                'quantity' => $qty,
                'required_level' => $this->requiredCreatureLevel($item),
                'bonuses' => $scaled,
            ];
        }

        return $lines;
    }

    /**
     * Le bonus d’un objet ne compte qu’au niveau de créature supérieur ou égal au sien.
     *
     * Sans niveau de créature, tous les objets sont gardés (liste brute).
     */
    private function appliesAtCreatureLevel(object $item, ?int $creatureLevel): bool
    {
        if ($creatureLevel === null) {
            return true;
        }

        return $creatureLevel >= $this->requiredCreatureLevel($item);
    }

    /**
     * Niveau minimal de la créature pour profiter de l’objet. Vide ou illisible → 1.
     *
     * @example $this->requiredCreatureLevel((object) ['level' => '5']) // 5
     */
    private function requiredCreatureLevel(object $item): int
    {
        $raw = trim((string) ($item->level ?? ''));
        if ($raw === '') {
            return 1;
        }
        if (is_numeric($raw)) {
            return max(1, (int) $raw);
        }
        if (preg_match_all('/\d+/', $raw, $matches) !== false && $matches[0] !== []) {
            $levels = array_values(array_filter(
                array_map(intval(...), $matches[0]),
                static fn (int $level): bool => $level >= 1,
            ));
            if ($levels !== []) {
                return min($levels);
            }
        }

        return 1;
    }

    /**
     * Un objet possédé mais non porté n’entre pas dans les totaux.
     */
    private function isEquipped(object $item): bool
    {
        $flag = $item->pivot->equipped ?? true;

        return filter_var($flag, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @param  Item|object{effect?: mixed, bonus?: mixed, level?: mixed}  $item
     * @return array<string, float>
     */
    private function decodeItemBonuses(object $item): array
    {
        return $this->decoder->decode($item->effect ?? null, $item->bonus ?? null);
    }
}
