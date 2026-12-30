<?php

declare(strict_types=1);

namespace App\Http\Requests\Entity;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Repos court ou long d’un PNJ depuis la fiche Full.
 *
 * @example POST /entities/npcs/38/rest { "kind": "short", "consumables": [{ "id": 12, "quantity": 2 }] }
 */
class RestNpcRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }
        $npc = $this->route('npc');

        return $npc !== null && $user->can('update', $npc);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', 'string', Rule::in(['short', 'long'])],
            'consumables' => ['sometimes', 'array', 'max:20'],
            'consumables.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            'consumables.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }
}
