<?php

declare(strict_types=1);

namespace App\Http\Requests\Spell\Concerns;

use App\Models\Entity\Item;
use App\Models\Entity\Spell;

/**
 * Mutations de degrés : même droit que update sur le porteur (sort ou équipement).
 */
trait AuthorizesSpellDegreeMutation
{
    public function authorize(): bool
    {
        $spell = $this->route('spell');
        if ($spell instanceof Spell) {
            return $this->user()?->can('update', $spell) ?? false;
        }

        $item = $this->route('item');
        if ($item instanceof Item) {
            return $this->user()?->can('update', $item) ?? false;
        }

        return false;
    }
}
