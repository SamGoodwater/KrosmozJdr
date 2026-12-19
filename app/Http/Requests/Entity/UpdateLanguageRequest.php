<?php

declare(strict_types=1);

namespace App\Http\Requests\Entity;

use App\Http\Requests\Concerns\ResolvesRouteModelId;
use App\Models\Entity\Language;
use App\Rules\UniqueEntityName;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Mise à jour d'une langue.
 *
 * @example $request->validated()
 */
class UpdateLanguageRequest extends FormRequest
{
    use ResolvesRouteModelId;

    public function authorize(): bool
    {
        $language = $this->route('language');

        return $language instanceof Language
            && $this->user()?->can('update', $language) === true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->exists('color')) {
            return;
        }

        $color = $this->input('color');
        if (! is_string($color) || trim($color) === '') {
            $this->merge(['color' => '#64748b']);

            return;
        }

        $value = trim($color);
        $this->merge([
            'color' => str_starts_with($value, '#') ? $value : '#'.$value,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255', new UniqueEntityName('languages', $this->routeModelId('language'))],
            'description' => ['sometimes', 'nullable', 'string'],
            'color' => ['sometimes', 'required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }
}
