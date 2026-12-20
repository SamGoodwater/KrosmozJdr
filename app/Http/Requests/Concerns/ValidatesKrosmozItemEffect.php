<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Models\Entity\Item;
use App\Support\Entity\ItemBonusEntries;
use App\Support\Entity\KrosmozItemEffectValidator;
use Illuminate\Validation\Validator;

/**
 * Valide les bonus jouables d’un équipement (`bonus_entries` ou `effect`).
 *
 * Le formulaire d’édition envoie `bonus_entries` ; le contrôleur les projette
 * ensuite dans `effect`. Sans cette projection, un bonus incompatible passerait.
 *
 * @example
 * // PATCH item : bonus_entries[{characteristic_key: failure_hit_creature}] → clés courtes + type d’objet.
 */
trait ValidatesKrosmozItemEffect
{
    protected function validateKrosmozItemEffect(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        $typeId = $this->resolveKrosmozItemTypeId();
        $effectValidator = app(KrosmozItemEffectValidator::class);

        if ($this->has('bonus_entries')) {
            $flat = ItemBonusEntries::flatNumericMap(
                ItemBonusEntries::normalize($this->input('bonus_entries')),
            );
            $intMap = [];
            foreach ($flat as $key => $value) {
                $intMap[(string) $key] = (int) $value;
            }
            foreach ($effectValidator->validateBonusMap($intMap, $typeId) as $message) {
                $validator->errors()->add('bonus_entries', $message);
            }

            return;
        }

        if (! $this->has('effect')) {
            return;
        }

        $effect = $this->input('effect');
        if ($effect === null || $effect === '') {
            return;
        }
        if (! is_string($effect)) {
            $validator->errors()->add('effect', 'effect : chaîne JSON attendue.');

            return;
        }

        foreach ($effectValidator->validateFlatEffectJson($effect, $typeId) as $message) {
            $validator->errors()->add('effect', $message);
        }
    }

    /**
     * Type d’objet de la requête, sinon celui déjà enregistré sur la fiche.
     */
    protected function resolveKrosmozItemTypeId(): ?int
    {
        $itemTypeId = $this->input('item_type_id');
        if (is_numeric($itemTypeId)) {
            return (int) $itemTypeId;
        }

        $item = $this->route('item');
        if ($item instanceof Item && $item->item_type_id !== null) {
            return (int) $item->item_type_id;
        }

        return null;
    }
}
