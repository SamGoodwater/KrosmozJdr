<?php

declare(strict_types=1);

namespace App\Http\Requests\Entity;

use App\Support\Creature\CreatureComposableColumns;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Lecture d’une caractéristique pour le modal Full.
 *
 * @example GET /entities/npcs/38/characteristic?column=vitality
 */
class ShowCreatureSheetCharacteristicRequest extends FormRequest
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
    public function validationData(): array
    {
        return [
            'column' => $this->query('column'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'column' => ['required', 'string', 'max:64', Rule::in(CreatureComposableColumns::COLUMNS)],
        ];
    }
}
