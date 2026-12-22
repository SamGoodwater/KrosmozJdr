<?php

declare(strict_types=1);

namespace App\Http\Requests\PlayLog;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Attribution d’une créature dans un scénario.
 *
 * @example POST /play-log/assignment { "scenario_id": 3, "creature_id": 12 }
 */
class PlayLogAssignmentRequest extends FormRequest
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
        $userIdRule = $this->isMethod('post')
            ? ['sometimes', 'nullable', 'integer', 'min:1']
            : ['sometimes', 'nullable', 'integer', 'min:1'];

        return [
            'scenario_id' => ['required', 'integer', 'min:1'],
            'creature_id' => ['required', 'integer', 'min:1'],
            'user_id' => $userIdRule,
        ];
    }
}
