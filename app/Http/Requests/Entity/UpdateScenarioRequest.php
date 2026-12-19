<?php

namespace App\Http\Requests\Entity;

use App\Enums\EntityState;
use App\Http\Requests\Concerns\GuardsPlayableState;
use App\Http\Requests\Concerns\ResolvesRouteModelId;
use App\Http\Requests\Concerns\RestrictsAccessLevelMutation;
use App\Models\Entity\Scenario;
use App\Rules\UniqueEntityName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * FormRequest pour la mise à jour d'un Scenario.
 *
 * Valide les champs principaux d'un scénario.
 */
class UpdateScenarioRequest extends FormRequest
{
    use GuardsPlayableState;
    use ResolvesRouteModelId;
    use RestrictsAccessLevelMutation;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $model = $this->route('scenario');

        return $model instanceof Scenario && ($this->user()?->can('update', $model) === true);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255', new UniqueEntityName('scenarios', $this->routeModelId('scenario'))],
            'description' => ['nullable', 'string', 'max:1000'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('scenarios', 'slug')->ignore($this->route('scenario'))],
            'keyword' => ['nullable', 'string', 'max:255'],
            'is_public' => ['sometimes', 'required', 'boolean'],
            'progress_state' => ['sometimes', 'required', 'integer', 'in:0,1,2,3'],
            'state' => ['sometimes', 'nullable', 'string', EntityState::rule()],
            'read_level' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:5'],
            'write_level' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:5', 'gte:read_level'],
            'image' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function playableModelClass(): string
    {
        return Scenario::class;
    }

    protected function prepareForValidation(): void
    {
        $this->stripAccessLevelsUnlessAdmin();
    }
}
