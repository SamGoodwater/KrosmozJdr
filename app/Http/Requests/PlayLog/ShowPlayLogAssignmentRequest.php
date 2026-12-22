<?php

declare(strict_types=1);

namespace App\Http\Requests\PlayLog;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Contexte d’attribution pour une fiche.
 *
 * @example GET /play-log/assignment?scenario_id=3&creature_id=12
 */
class ShowPlayLogAssignmentRequest extends FormRequest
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
            'scenario_id' => ['required', 'integer', 'min:1'],
            'creature_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
