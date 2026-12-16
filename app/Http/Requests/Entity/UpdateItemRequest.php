<?php

namespace App\Http\Requests\Entity;

use App\Http\Requests\Concerns\RestrictsAccessLevelMutation;
use App\Enums\EntityState;
use App\Http\Requests\Concerns\GuardsPlayableState;
use App\Http\Requests\Concerns\HasCharacteristicValidation;
use App\Http\Requests\Concerns\ValidatesKrosmozItemEffect;
use App\Models\Entity\Item;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * FormRequest pour la mise à jour d'un Item.
 *
 * Les min/max des champs liés aux caractéristiques (level, rarity, etc.)
 * sont dérivés de CharacteristicGetterService (entity item).
 */
class UpdateItemRequest extends FormRequest
{
    use RestrictsAccessLevelMutation;

    use GuardsPlayableState;
    use HasCharacteristicValidation;
    use ValidatesKrosmozItemEffect;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $model = $this->route('item');

        return $model instanceof Item && ($this->user()?->can('update', $model) === true);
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
            'level' => array_merge(
                ['nullable', 'integer'],
                $this->characteristicMinMaxRules('level', 'item') ?: ['min:0']
            ),
            'description' => ['nullable', 'string'],
            'effect' => ['nullable', 'string'],
            'bonus' => ['nullable', 'string'],
            'bonus_entries' => ['nullable', 'array'],
            'bonus_entries.*.id' => ['nullable', 'string'],
            'bonus_entries.*.type' => ['required_with:bonus_entries', 'string'],
            'bonus_entries.*.condition' => ['nullable', 'string'],
            'bonus_entries.*.comment' => ['nullable', 'string'],
            'bonus_entries.*.characteristic_key' => ['nullable', 'string', 'max:64'],
            'bonus_entries.*.key' => ['nullable', 'string', 'max:64'],
            'bonus_entries.*.value' => ['nullable'],
            'bonus_entries.*.entity_id' => ['nullable', 'integer', 'min:1'],
            'bonus_entries.*.entity_name' => ['nullable', 'string', 'max:255'],
            'bonus_entries.*.text' => ['nullable', 'string'],
            'bonus_entries.*.degree_id' => ['nullable', 'integer', 'min:1'],
            'recipe' => ['nullable', 'string'],
            'price_custom' => ['nullable', 'integer'],
            'price_formula' => ['nullable', 'string', 'max:512'],
            'price_total_forced' => ['nullable', 'boolean'],
            'price_include_bonus' => ['nullable', 'boolean'],
            'price_include_resources' => ['nullable', 'boolean'],
            'rarity' => $this->characteristicRules('rarity', 'item') ?: ['nullable', 'integer', 'min:0'],
            'dofus_version' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'string', EntityState::rule()],
            'read_level' => ['nullable', 'integer', 'min:0', 'max:5'],
            'write_level' => ['nullable', 'integer', 'min:0', 'max:5', 'gte:read_level'],
            'image' => ['nullable', 'string', 'max:255'],
            'auto_update' => ['nullable', 'boolean'],
            'item_type_id' => ['nullable', 'integer', 'exists:item_types,id'],
            /** Modal EntitySurfaceHost : stay → JSON sans en-tête Inertia. */
            'redirect_after_update' => ['nullable', 'string', 'in:stay,index,show,edit'],
        ];
    }

    protected function playableModelClass(): string
    {
        return Item::class;
    }

    protected function prepareForValidation(): void
    {
        $this->stripAccessLevelsUnlessAdmin();
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateKrosmozItemEffect($validator);
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $this->rejectUnauthorizedPlayableState($validator);
        });
    }
}
