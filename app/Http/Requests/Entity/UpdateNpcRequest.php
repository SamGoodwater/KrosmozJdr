<?php

namespace App\Http\Requests\Entity;

use App\Enums\EntityState;
use App\Http\Requests\Concerns\GuardsPlayableState;
use App\Http\Requests\Concerns\RestrictsAccessLevelMutation;
use App\Http\Requests\Concerns\ValidatesCreatureComposableCharacteristics;
use App\Models\Entity\Npc;
use App\Rules\UniqueNpcName;
use App\Support\Npc\Career\NpcCareerPreparer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

/**
 * Mise à jour d’un PNJ (champs coquille + identité Creature).
 */
class UpdateNpcRequest extends FormRequest
{
    use GuardsPlayableState;
    use RestrictsAccessLevelMutation;
    use ValidatesCreatureComposableCharacteristics;

    public function authorize(): bool
    {
        $model = $this->route('npc');

        return $model instanceof Npc && ($this->user()?->can('update', $model) === true);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge([
            'creature_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:creatures,id',
                Rule::unique('npcs', 'creature_id')->ignore($this->npcId())->whereNull('deleted_at'),
            ],
            'name' => ['sometimes', 'nullable', 'string', 'max:255', new UniqueNpcName($this->npcId())],
            'description' => ['nullable', 'string'],
            'level' => ['nullable', 'string', 'max:255'],
            'life_dice_total' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100000'],
            'life_dice' => ['sometimes', 'nullable', 'string', 'max:16', 'regex:/^(?:1)?d(?:6|8|10|12)$/i'],
            'location' => ['nullable', 'string', 'max:255'],
            'story' => ['nullable', 'string'],
            'temperament' => ['nullable', 'string'],
            'age' => ['nullable', 'string', 'max:255'],
            'size' => ['nullable', 'string', 'max:255'],
            'weight' => ['nullable', 'string', 'max:255'],
            'npc_role' => ['nullable', 'string', 'max:65000'],
            'breed_id' => ['nullable', 'integer', 'exists:breeds,id'],
            'specialization_id' => ['nullable', 'integer', 'exists:specializations,id'],
            'specialization_style' => ['sometimes', 'nullable', 'string', 'max:64'],
            'career' => ['sometimes', 'array'],
            'state' => ['nullable', 'string', EntityState::rule()],
            'read_level' => ['nullable', 'integer', 'min:0', 'max:4'],
            'write_level' => ['nullable', 'integer', 'min:0', 'max:4'],
            'created_by' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'image' => ['sometimes', 'nullable', 'string', 'max:2048'],
        ], $this->creatureComposableFieldRules());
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
            $this->validateCreatureLevelField($validator);
            $this->validateCreatureComposableFields($validator);
        });
        $validator->after(function (Validator $validator): void {
            $this->validateCareer($validator);
        });
    }

    /**
     * Barème de carrière : emplacements de classe, quotas, ids du sac.
     */
    private function validateCareer(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }
        $npc = $this->route('npc');
        if (! $npc instanceof Npc) {
            return;
        }
        $payload = $this->all();
        if (! array_key_exists('career', $payload)
            && ! array_key_exists('breed_id', $payload)
            && ! array_key_exists('specialization_id', $payload)
            && ! array_key_exists('specialization_style', $payload)) {
            return;
        }

        try {
            app(NpcCareerPreparer::class)->prepare($npc, $payload);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                foreach ($messages as $message) {
                    $validator->errors()->add($key, $message);
                }
            }
        }
    }

    protected function playableModelClass(): string
    {
        return Npc::class;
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
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim((string) $this->input('name'))]);
        }

        // `creatures.level` NOT NULL : retirer null/vide (ConvertEmptyStringsToNull).
        if ($this->exists('level')) {
            $level = $this->input('level');
            if ($level === null || (is_string($level) && trim($level) === '')) {
                $this->request->remove('level');
                $this->query->remove('level');
            }
        }
    }

    private function npcId(): ?int
    {
        $npc = $this->route('npc');
        if ($npc instanceof Npc) {
            return (int) $npc->id;
        }

        return is_numeric($npc) ? (int) $npc : null;
    }
}
