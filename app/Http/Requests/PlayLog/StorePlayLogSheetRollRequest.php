<?php

declare(strict_types=1);

namespace App\Http\Requests\PlayLog;

use App\Models\PlayLogMessage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Jet lancé depuis une fiche lisible.
 *
 * @example POST /play-log/rolls { "creature_id": 12, "source": "skill", "key": "perception_creature" }
 */
class StorePlayLogSheetRollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'creature_id' => ['required', 'integer', 'min:1'],
            'source' => ['required', 'string', Rule::in([
                'characteristic',
                'skill',
                'save',
                'initiative',
                'touch',
                'death_save',
                'formula',
                'health',
                'shield',
                'temp',
                'hit_dice',
            ])],
            'key' => ['sometimes', 'nullable', 'string', 'max:64'],
            'mode' => ['sometimes', 'nullable', 'string', Rule::in(PlayLogMessage::MODES)],
            'scenario_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'level' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:30'],
            'body' => ['sometimes', 'nullable', 'string', 'max:120'],
            'formula' => [
                Rule::requiredIf(fn (): bool => in_array((string) $this->input('source'), [
                    'formula',
                    'health',
                    'shield',
                    'temp',
                    'hit_dice',
                ], true)),
                'nullable',
                'string',
                'max:64',
            ],
            'health_sign' => ['sometimes', 'nullable', 'integer', Rule::in([-1, 1])],
        ];
    }
}
