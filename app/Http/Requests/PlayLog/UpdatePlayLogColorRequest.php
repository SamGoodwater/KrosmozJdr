<?php

declare(strict_types=1);

namespace App\Http\Requests\PlayLog;

use App\Services\PlayLog\PlayLogColorPalette;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Couleur des bulles du journal.
 *
 * @example PATCH /play-log/color { "play_log_color": "red-800", "scenario_id": 3 }
 */
class UpdatePlayLogColorRequest extends FormRequest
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
            'play_log_color' => ['nullable', 'string', Rule::in(PlayLogColorPalette::KEYS)],
            'scenario_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'creature_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }
}
