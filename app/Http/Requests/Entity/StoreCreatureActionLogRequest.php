<?php

declare(strict_types=1);

namespace App\Http\Requests\Entity;

use App\Models\CreatureActionLog;
use App\Models\Entity\Creature;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Journal de séance envoyé depuis la fiche (PV, dés, épuisement…).
 *
 * @example POST /entities/creatures/12/action-logs `{ "kind": "vitals", "summary": "PV : 12 → 8" }`
 */
class StoreCreatureActionLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $creature = $this->route('creature');

        return $user !== null
            && $creature instanceof Creature
            && $user->can('logPlayAction', $creature);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', 'string', Rule::in(CreatureActionLog::SESSION_KINDS)],
            'summary' => ['required', 'string', 'max:255'],
            'payload' => ['sometimes', 'nullable', 'array', 'max:24'],
            'payload.*' => ['nullable'],
        ];
    }
}
