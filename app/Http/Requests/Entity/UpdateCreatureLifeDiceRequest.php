<?php

declare(strict_types=1);

namespace App\Http\Requests\Entity;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Application du calculateur de PV depuis la fiche Full.
 *
 * @example PATCH /entities/npcs/38/life-dice { "life_dice_total": 42, "life_dice": "1d8" }
 */
class UpdateCreatureLifeDiceRequest extends FormRequest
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
            'life_dice_total' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000'],
            'life_dice' => ['sometimes', 'nullable', 'string', 'max:16', 'regex:/^(?:1)?d(?:6|8|10|12)$/i'],
            'life_formula' => ['sometimes', 'nullable', 'string', 'max:64'],
            'clear_explicit_life' => ['sometimes', 'boolean'],
        ];
    }
}
