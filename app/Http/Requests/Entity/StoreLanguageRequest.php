<?php

declare(strict_types=1);

namespace App\Http\Requests\Entity;

use App\Models\Entity\Language;
use App\Rules\UniqueEntityName;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création d'une langue (nom, description, couleur).
 *
 * @example $request->validated()
 */
class StoreLanguageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Language::class) === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'color' => $this->normalizedColor($this->input('color')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', new UniqueEntityName('languages')],
            'description' => ['nullable', 'string'],
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    private function normalizedColor(mixed $color): string
    {
        if (! is_string($color) || trim($color) === '') {
            return '#64748b';
        }

        $value = trim($color);

        return str_starts_with($value, '#') ? $value : '#'.$value;
    }
}
