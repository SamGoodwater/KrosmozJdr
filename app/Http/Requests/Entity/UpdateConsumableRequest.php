<?php

namespace App\Http\Requests\Entity;

use App\Http\Requests\Concerns\RestrictsAccessLevelMutation;
use App\Enums\EntityState;
use App\Http\Requests\Concerns\GuardsPlayableState;
use App\Http\Requests\Concerns\HasCharacteristicValidation;
use App\Models\Entity\Consumable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * FormRequest pour la mise à jour d'un Consumable.
 *
 * Valide les champs principaux d'un consommable.
 * Les min/max des champs liés aux caractéristiques (rarity, etc.) sont dérivés de CharacteristicGetterService.
 */
class UpdateConsumableRequest extends FormRequest
{
    use RestrictsAccessLevelMutation;

    use GuardsPlayableState;
    use HasCharacteristicValidation;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $model = $this->route('consumable');

        return $model instanceof Consumable && ($this->user()?->can('update', $model) === true);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'effect' => ['nullable', 'string'],
            'bonus' => ['nullable', 'string'],
            'level' => ['nullable', 'string', 'max:255'],
            'recipe' => ['nullable', 'string'],
            'price_custom' => ['nullable', 'integer'],
            'rarity' => $this->characteristicRules('rarity', 'consumable') ?: ['nullable', 'integer', 'min:0'],
            'state' => ['nullable', 'string', EntityState::rule()],
            'read_level' => ['nullable', 'integer', 'min:0', 'max:5'],
            'write_level' => ['nullable', 'integer', 'min:0', 'max:5', 'gte:read_level'],
            'dofus_version' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'string', 'max:255'],
            'auto_update' => ['nullable', 'boolean'],
            'official_id' => ['nullable', 'string', 'max:255'],
            'dofusdb_id' => ['nullable', 'string', 'max:255'],
            'consumable_type_id' => ['nullable', 'integer', 'exists:consumable_types,id'],
            /** Modal EntitySurfaceHost : stay → JSON sans en-tête Inertia. */
            'redirect_after_update' => ['nullable', 'string', 'in:stay,index,show,edit'],
        ];
    }

    protected function playableModelClass(): string
    {
        return Consumable::class;
    }

    protected function prepareForValidation(): void
    {
        $this->stripAccessLevelsUnlessAdmin();
    }
}
