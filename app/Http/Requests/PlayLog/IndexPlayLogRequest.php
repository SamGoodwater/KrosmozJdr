<?php

declare(strict_types=1);

namespace App\Http\Requests\PlayLog;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Liste du journal personnel ou d’un scénario.
 *
 * @example GET /play-log?scenario_id=3&after_id=40
 */
class IndexPlayLogRequest extends FormRequest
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
            'after_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }
}
