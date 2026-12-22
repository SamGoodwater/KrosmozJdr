<?php

declare(strict_types=1);

namespace App\Http\Requests\PlayLog;

use App\Models\PlayLogMessage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Relance d’un jet déjà publié.
 *
 * @example POST /play-log/12/reroll { "mode": "disadvantage" }
 */
class RerollPlayLogRequest extends FormRequest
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
            'mode' => ['sometimes', 'nullable', 'string', Rule::in(PlayLogMessage::MODES)],
        ];
    }
}
