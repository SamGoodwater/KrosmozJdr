<?php

declare(strict_types=1);

namespace App\Http\Requests\Entity;

use App\Support\Creature\CreatureComposableColumns;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Bonus, formule ou total forcé d’une caractéristique sur la fiche Full.
 *
 * @example PATCH /entities/npcs/38/characteristic { "column": "vitality", "mode": "bonus", "value": "1" }
 */
class UpdateCreatureSheetCharacteristicRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }
        $entity = $this->route('npc') ?? $this->route('monster');

        return $entity !== null && $user->can('update', $entity);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'column' => ['required', 'string', 'max:64', Rule::in(CreatureComposableColumns::COLUMNS)],
            'mode' => ['required', 'string', Rule::in(['bonus', 'forced'])],
            'value' => ['nullable', 'string', 'max:255'],
            'mastery' => ['nullable', 'integer', 'min:0', 'max:2'],
            'save_mastery' => ['nullable', 'integer', 'min:0', 'max:1'],
            'resistance_percent' => ['nullable', 'integer', Rule::in([-100, -50, 0, 50, 100])],
            'reset_career' => ['sometimes', 'boolean'],
        ];
    }
}
