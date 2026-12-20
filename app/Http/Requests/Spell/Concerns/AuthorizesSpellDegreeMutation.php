<?php

declare(strict_types=1);

namespace App\Http\Requests\Spell\Concerns;

use App\Models\Entity\Condition;
use App\Models\Entity\Consumable;
use App\Models\Entity\CreatureTrait;
use App\Models\Entity\Item;
use App\Models\Entity\Spell;
use Illuminate\Database\Eloquent\Model;

/**
 * Mutations de degrés : même droit que update sur le porteur
 * (sort, équipement, consommable, trait ou état).
 *
 * @example (new SyncSpellDegreesBulkRequest)->authorize()
 */
trait AuthorizesSpellDegreeMutation
{
    public function authorize(): bool
    {
        foreach (['spell', 'item', 'consumable', 'creatureTrait', 'condition'] as $parameter) {
            $owner = $this->route($parameter);
            if ($owner instanceof Model && $this->isDegreeOwner($owner)) {
                return $this->user()?->can('update', $owner) ?? false;
            }
        }

        return false;
    }

    /**
     * @param  Model  $owner  Porteur résolu par la route
     */
    private function isDegreeOwner(Model $owner): bool
    {
        return $owner instanceof Spell
            || $owner instanceof Item
            || $owner instanceof Consumable
            || $owner instanceof CreatureTrait
            || $owner instanceof Condition;
    }
}
