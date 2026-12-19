<?php

namespace App\Http\Requests\Entity;

use App\Enums\EntityState;
use App\Http\Requests\Concerns\GuardsPlayableState;
use App\Http\Requests\Concerns\RestrictsAccessLevelMutation;
use App\Models\Entity\Creature;
use App\Models\Entity\Npc;
use App\Rules\UniqueNpcName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Création d’un PNJ (crée une Creature si `name` est fourni sans `creature_id`).
 */
class StoreNpcRequest extends FormRequest
{
    use GuardsPlayableState;
    use RestrictsAccessLevelMutation;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Npc::class) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'creature_id' => [
                'nullable',
                'integer',
                'exists:creatures,id',
                'required_without:name',
                Rule::unique('npcs', 'creature_id')->whereNull('deleted_at'),
            ],
            'name' => ['required_without:creature_id', 'string', 'max:255', new UniqueNpcName],
            'description' => ['nullable', 'string'],
            'level' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'story' => ['nullable', 'string'],
            'temperament' => ['nullable', 'string'],
            'age' => ['nullable', 'string', 'max:255'],
            'size' => ['nullable', 'string', 'max:255'],
            'weight' => ['nullable', 'string', 'max:255'],
            'npc_role' => ['nullable', 'string', 'max:65000'],
            'breed_id' => ['nullable', 'integer', 'exists:breeds,id'],
            'specialization_id' => ['nullable', 'integer', 'exists:specializations,id'],
            'state' => ['nullable', 'string', EntityState::rule()],
            'read_level' => ['nullable', 'integer', 'min:0', 'max:4'],
            'write_level' => ['nullable', 'integer', 'min:0', 'max:4'],
        ];
    }

    protected function playableModelClass(): string
    {
        return Npc::class;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->filled('name') || ! $this->filled('creature_id')) {
                return;
            }
            $name = Creature::query()->whereKey((int) $this->input('creature_id'))->value('name');
            if (! is_string($name) || trim($name) === '') {
                return;
            }
            (new UniqueNpcName)->validate('name', $name, function (string $message) use ($validator): void {
                $validator->errors()->add('name', $message);
            });
        });
    }

    protected function prepareForValidation(): void
    {
        $this->stripAccessLevelsUnlessAdmin();
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim((string) $this->input('name'))]);
        }
    }
}
