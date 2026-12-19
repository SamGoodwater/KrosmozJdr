<?php

namespace App\Http\Requests\Entity;

use App\Enums\EntityState;
use App\Http\Requests\Concerns\FillsNarrativeSheetDefaults;
use App\Http\Requests\Concerns\GuardsPlayableState;
use App\Http\Requests\Concerns\RestrictsAccessLevelMutation;
use App\Models\Entity\Scenario;
use App\Rules\UniqueEntityName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * FormRequest pour la création d'un Scenario.
 *
 * Valide les champs principaux d'un scénario.
 */
class StoreScenarioRequest extends FormRequest
{
    use FillsNarrativeSheetDefaults;
    use GuardsPlayableState;
    use RestrictsAccessLevelMutation;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Scenario::class) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', new UniqueEntityName('scenarios')],
            'description' => ['nullable', 'string', 'max:1000'],
            'slug' => ['required', 'string', 'max:255', 'unique:scenarios,slug'],
            'keyword' => ['nullable', 'string', 'max:255'],
            'is_public' => ['required', 'boolean'],
            'progress_state' => ['required', 'integer', 'in:0,1,2,3'],
            'state' => ['nullable', 'string', EntityState::rule()],
            'read_level' => ['nullable', 'integer', 'min:0', 'max:5'],
            'write_level' => ['nullable', 'integer', 'min:0', 'max:5', 'gte:read_level'],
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
        $this->fillNarrativeSheetDefaults(Scenario::class);
    }
}
