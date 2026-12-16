<?php

declare(strict_types=1);

namespace App\Services\Seeder\Consumable;

use App\Models\Entity\Consumable;
use App\Models\Type\ConsumableType;

/**
 * Importe les consommables utilitaires JDR (sans recette, prix custom).
 *
 * Idempotent. Upsert sur `dofusdb_id` ou `official_id`.
 *
 * @example $result = app(UtilityConsumableSeederImporter::class)->import();
 */
final class UtilityConsumableSeederImporter
{
    /**
     * @param  bool  $overwrite  False = ignorer les fiches déjà présentes
     * @return array{
     *     created: list<string>,
     *     updated: list<string>,
     *     skipped: list<string>
     * }
     */
    public function import(?UtilityConsumableCatalog $catalog = null, bool $overwrite = true): array
    {
        $catalog ??= UtilityConsumableCatalog::load();
        $created = [];
        $updated = [];
        $skipped = [];

        if ($overwrite) {
            $this->ensureTypesPlayable($catalog);
        }

        foreach ($catalog->entries() as $entry) {
            $typeId = $this->resolveTypeId($entry['type_dofus_id']);
            if ($typeId === null) {
                $skipped[] = $entry['name'].' : type '.$entry['type_dofus_id'].' introuvable';

                continue;
            }

            $consumable = $this->findConsumable($entry);
            $wasNew = $consumable === null;
            if (! $wasNew && ! $overwrite) {
                $skipped[] = $entry['name'].' : déjà présent, conservation';

                continue;
            }
            $consumable ??= new Consumable;

            $attributes = [
                'name' => $entry['name'],
                'level' => $entry['level'],
                'effect' => $entry['effect'],
                'bonus' => $entry['bonus'],
                'po_min' => $entry['po_min'] ?? '0',
                'po_max' => $entry['po_max'] ?? '0',
                'area' => $entry['area'] ?? 'point',
                'duration' => $entry['duration'] ?? null,
                'casting_time' => $entry['casting_time'] ?? null,
                'recipe' => null,
                'rarity' => $entry['rarity'],
                'state' => Consumable::STATE_PLAYABLE,
                'read_level' => 0,
                'write_level' => 3,
                'dofus_version' => '3',
                'auto_update' => false,
                'consumable_type_id' => $typeId,
                'created_by' => null,
                'price_calculated' => 0,
                'price_custom' => $entry['price'],
            ];
            if ($entry['dofusdb_id'] !== null) {
                $attributes['dofusdb_id'] = $entry['dofusdb_id'];
            }
            if ($entry['official_id'] !== null) {
                $attributes['official_id'] = $entry['official_id'];
            }
            if ($entry['description'] !== null) {
                $attributes['description'] = $entry['description'];
            }

            $consumable->fill($attributes);
            $consumable->save();
            $consumable->resources()->sync([]);

            $wasNew ? $created[] = $entry['name'] : $updated[] = $entry['name'];
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
        ];
    }

    private function ensureTypesPlayable(UtilityConsumableCatalog $catalog): void
    {
        foreach ($catalog->types() as $type) {
            ConsumableType::query()
                ->where('dofusdb_type_id', $type['dofusdb_type_id'])
                ->update([
                    'state' => ConsumableType::STATE_PLAYABLE,
                    'show_in_catalog' => true,
                ]);
        }
    }

    /**
     * @param  array{dofusdb_id: string|null, official_id: string|null}  $entry
     */
    private function findConsumable(array $entry): ?Consumable
    {
        if ($entry['dofusdb_id'] !== null) {
            $byDofus = Consumable::query()->where('dofusdb_id', $entry['dofusdb_id'])->first();
            if ($byDofus !== null) {
                return $byDofus;
            }
        }
        if ($entry['official_id'] !== null) {
            return Consumable::query()->where('official_id', $entry['official_id'])->first();
        }

        return null;
    }

    private function resolveTypeId(int $dofusTypeId): ?int
    {
        $id = ConsumableType::query()
            ->where('dofusdb_type_id', $dofusTypeId)
            ->value('id');

        return is_numeric($id) ? (int) $id : null;
    }
}
