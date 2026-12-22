<?php

declare(strict_types=1);

namespace App\Http\Requests\PlayLog;

use App\Models\PlayLogMessage;
use App\Services\PlayLog\PlayLogService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Texte ou commande de jet.
 *
 * @example POST /play-log { "body": "/r 1d20+5", "mode": "advantage" }
 */
class StorePlayLogRequest extends FormRequest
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
            'scenario_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'body' => ['required', 'string', 'max:'.PlayLogService::BODY_MAX],
            'mode' => ['sometimes', 'nullable', 'string', Rule::in(PlayLogMessage::MODES)],
            'speaker_creature_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }
}
