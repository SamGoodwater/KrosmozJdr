<?php

namespace App\Http\Requests\Entity;

use App\Enums\EntityState;
use App\Http\Requests\Concerns\GuardsPlayableState;
use App\Http\Requests\Concerns\ResolvesRouteModelId;
use App\Http\Requests\Concerns\RestrictsAccessLevelMutation;
use App\Models\Entity\Campaign;
use App\Rules\UniqueEntityName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCampaignRequest extends FormRequest
{
    use GuardsPlayableState;
    use ResolvesRouteModelId;
    use RestrictsAccessLevelMutation;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $model = $this->route('campaign');

        return $model instanceof Campaign && ($this->user()?->can('update', $model) === true);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255', new UniqueEntityName('campaigns', $this->routeModelId('campaign'))],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('campaigns', 'slug')->ignore($this->route('campaign'))],
            'keyword' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_public' => ['sometimes', 'required', 'boolean'],
            'progress_state' => ['sometimes', 'required', 'integer', 'in:0,1,2,3'],
            'state' => ['sometimes', 'nullable', 'string', EntityState::rule()],
            'read_level' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:5'],
            'write_level' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:5', 'gte:read_level'],
            'image' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    protected function playableModelClass(): string
    {
        return Campaign::class;
    }

    protected function prepareForValidation(): void
    {
        $this->stripAccessLevelsUnlessAdmin();
    }
}
