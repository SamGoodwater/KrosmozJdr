<?php

declare(strict_types=1);

namespace App\Http\Requests\Entity;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Recalcul des PV après un gain rétroactif de modificateur de Vitalité.
 *
 * @example PATCH /entities/npcs/38/life-recalculate { "hp_delta": 12 }
 */
class RecalculateCreatureLifeRequest extends FormRequest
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
            'hp_delta' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }
}
