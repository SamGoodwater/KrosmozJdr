<?php

declare(strict_types=1);

namespace App\Http\Requests\PlayLog;

use App\Services\PlayLog\PlayLogService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Édition d’un message texte.
 *
 * @example PATCH /play-log/12 { "body": "Corrigé" }
 */
class UpdatePlayLogRequest extends FormRequest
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
            'body' => ['required', 'string', 'max:'.PlayLogService::BODY_MAX],
        ];
    }
}
