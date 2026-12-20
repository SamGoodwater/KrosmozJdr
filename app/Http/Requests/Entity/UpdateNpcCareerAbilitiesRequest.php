<?php

declare(strict_types=1);

namespace App\Http\Requests\Entity;

use App\Support\Npc\Career\NpcCareerRules;
use App\Support\Profile\ProfileMasteryColumns;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Répartition des scores et choix points ou trait de la carrière.
 *
 * @example PATCH /entities/npcs/38/career-abilities { "scores": { "strong": 10, "intel": 10, "agi": 10, "chance": 8, "sagesse": 8, "vitality": 12 } }
 */
class UpdateNpcCareerAbilitiesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $npc = $this->route('npc');

        return $user !== null && $npc !== null && $user->can('update', $npc);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $abilityLevels = implode(',', array_values(array_filter(
            NpcCareerRules::ABILITY_LEVELS,
            static fn (int $level): bool => $level !== 1,
        )));
        $skillLevels = implode(',', NpcCareerRules::SPEC_LEVELS);

        return [
            'scores' => ['sometimes', 'array:'.implode(',', NpcCareerRules::ABILITIES)],
            'scores.*' => ['integer', 'min:6', 'max:40'],
            'abilities' => ['sometimes', 'array:'.$abilityLevels],
            'abilities.*' => ['array'],
            'abilities.*.mode' => ['nullable', 'string', 'in:points,trait'],
            'abilities.*.trait_id' => ['nullable', 'integer', 'min:1'],
            'abilities.*.grants' => ['nullable', 'array:'.implode(',', NpcCareerRules::ABILITIES)],
            'abilities.*.grants.*' => ['integer', 'min:0', 'max:2'],
            'skills' => ['sometimes', 'array:'.$skillLevels],
            'skills.*.skills' => ['nullable', 'array'],
            'skills.*.skills.*' => ['string', 'max:64', Rule::in(ProfileMasteryColumns::SKILL_COLUMNS)],
            'skills.*.expertises' => ['nullable', 'array'],
            'skills.*.expertises.*' => ['string', 'max:64', Rule::in(ProfileMasteryColumns::SKILL_COLUMNS)],
        ];
    }
}
