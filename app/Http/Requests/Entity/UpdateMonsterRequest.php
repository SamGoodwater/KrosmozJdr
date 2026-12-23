<?php

namespace App\Http\Requests\Entity;

use App\Enums\EntityState;
use App\Http\Requests\Concerns\GuardsPlayableState;
use App\Http\Requests\Concerns\RestrictsAccessLevelMutation;
use App\Http\Requests\Concerns\ValidatesCreatureComposableCharacteristics;
use App\Http\Requests\Concerns\ValidatesProfileMasteryFields;
use App\Models\Entity\Monster;
use App\Support\Creature\CreatureSize;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateMonsterRequest extends FormRequest
{
    use GuardsPlayableState;
    use RestrictsAccessLevelMutation;
    use ValidatesCreatureComposableCharacteristics;
    use ValidatesProfileMasteryFields;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $model = $this->route('monster');

        return $model instanceof Monster && ($this->user()?->can('update', $model) === true);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge([
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'size' => ['nullable', 'integer', CreatureSize::rule()],
            'is_boss' => ['nullable', 'boolean'],
            // Colonne string NOT NULL : null / vide → '' en prepareForValidation.
            'boss_pa' => ['nullable'],
            'life_formula' => ['nullable', 'string', 'max:64'],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'hostility' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:4'],
            'monster_race_id' => ['nullable', 'integer', 'exists:monster_races,id'],
            'dofus_version' => ['nullable', 'string', 'max:255'],
            'auto_update' => ['nullable', 'boolean'],
            'state' => ['nullable', 'string', EntityState::rule()],
            'read_level' => ['sometimes', 'integer', 'min:0', 'max:4'],
            'write_level' => ['sometimes', 'integer', 'min:0', 'max:4'],
            // ConvertEmptyStringsToNull : null/vide retiré en prepareForValidation (colonne NOT NULL).
            'level' => ['sometimes', 'nullable', 'string'],
            'life_dice_total' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000'],
            'life_dice' => ['sometimes', 'nullable', 'string', 'max:16', 'regex:/^(?:1)?d(?:6|8|10|12)$/i'],
            'life' => ['sometimes', 'nullable', 'string'],
            'created_by' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'image' => ['sometimes', 'nullable', 'string', 'max:2048'],
        ], $this->creatureComposableFieldRules(), $this->profileMasteryFieldRules());
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $this->rejectUnauthorizedPlayableState($validator);
        });
        $validator->after(function (Validator $validator): void {
            $this->validateCreatureLevelField($validator, 'level', 'monster');
            $this->validateCreatureComposableFields($validator);
        });
    }

    protected function playableModelClass(): string
    {
        return Monster::class;
    }

    protected function prepareForValidation(): void
    {
        $this->stripAccessLevelsUnlessAdmin();
        if ($this->user()?->isAdmin() !== true) {
            $payload = $this->all();
            unset($payload['created_by']);
            $this->replace($payload);
            $this->request->remove('created_by');
        }
        $this->normalizeBossPaForUpdate();
        $this->omitEmptyCreatureLevel();
    }

    /**
     * Ne toucher boss_pa que s’il est envoyé (ou is_boss décoché) — un PATCH partiel
     * (ex. race seule) ne doit pas écraser le pool existant.
     */
    private function normalizeBossPaForUpdate(): void
    {
        if ($this->exists('is_boss') && ! $this->boolean('is_boss')) {
            $this->merge(['boss_pa' => '']);

            return;
        }

        if (! $this->exists('boss_pa')) {
            return;
        }

        $bossPa = $this->input('boss_pa');
        if ($bossPa === null || $bossPa === '') {
            $this->merge(['boss_pa' => '']);
        } elseif (is_numeric($bossPa)) {
            $this->merge(['boss_pa' => (string) (int) $bossPa]);
        } else {
            $this->merge(['boss_pa' => '']);
        }
    }

    /**
     * `creatures.level` est NOT NULL : un champ vide (→ null via middleware) ne doit pas
     * écraser la valeur en base. On retire la clé pour un PATCH partiel sûr.
     */
    private function omitEmptyCreatureLevel(): void
    {
        if (! $this->exists('level')) {
            return;
        }

        $level = $this->input('level');
        if ($level !== null && ! (is_string($level) && trim($level) === '')) {
            return;
        }

        $this->request->remove('level');
        $this->query->remove('level');
    }
}
