<?php

namespace App\Http\Requests\Entity;

use App\Models\Entity\Monster;
use App\Models\Entity\Resource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Butin d'un monstre : `{ resources: { [resource_id]: { quantity: "1d3", drop_rate: "25" } } }`.
 *
 * - `quantity` : entier positif ou dé ndX (`1`, `3`, `1d3`, `2d4+1`) ; défaut `1`.
 * - `drop_rate` : pourcentage 0–100 (`15`, `12.5`) ou dé (`1d20`, `d4`) ; vide = non renseigné.
 */
class UpdateMonsterResourcesRequest extends FormRequest
{
    public const QUANTITY_PATTERN = '/^(\d+|\d*d\d+([+-]\d+)?)$/i';

    public const DROP_RATE_PATTERN = '/^(\d+(\.\d+)?%?|1?d\d+)$/i';

    public function authorize(): bool
    {
        $monster = $this->route('monster');

        return $monster instanceof Monster && $this->user()?->can('update', $monster) === true;
    }

    public function rules(): array
    {
        return [
            'resources' => ['nullable', 'array', 'max:100'],
            'resources.*' => ['array'],
            'resources.*.quantity' => ['nullable', 'string', 'max:32', 'regex:'.self::QUANTITY_PATTERN],
            'resources.*.drop_rate' => ['nullable', 'string', 'max:32', 'regex:'.self::DROP_RATE_PATTERN],
        ];
    }

    protected function prepareForValidation(): void
    {
        $raw = $this->input('resources');
        if (! is_array($raw)) {
            return;
        }

        $normalized = [];
        foreach ($raw as $id => $pivot) {
            $pivot = is_array($pivot) ? $pivot : [];
            $normalized[$id] = [
                'quantity' => $this->normalizeToken($pivot['quantity'] ?? null),
                'drop_rate' => $this->normalizeToken($pivot['drop_rate'] ?? null),
            ];
        }
        $this->merge(['resources' => $normalized]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $rows = $this->input('resources', []);
            if (! is_array($rows) || $rows === []) {
                return;
            }

            $ids = array_map('intval', array_keys($rows));
            $existing = Resource::query()->whereIn('id', $ids)->pluck('id')->all();
            foreach (array_diff($ids, $existing) as $missing) {
                $v->errors()->add("resources.{$missing}", 'Ressource introuvable.');
            }

            foreach ($rows as $id => $pivot) {
                $rate = $pivot['drop_rate'] ?? null;
                if (is_string($rate) && preg_match('/^(\d+(?:\.\d+)?)%?$/', $rate, $m) && ((float) $m[1] <= 0 || (float) $m[1] > 100)) {
                    $v->errors()->add("resources.{$id}.drop_rate", 'La chance de drop doit être comprise entre 0 et 100 %.');
                }
            }
        });
    }

    /**
     * @return array<int, array{quantity: string, drop_rate: string|null}>
     */
    public function validatedSyncPayload(): array
    {
        $rows = $this->validated()['resources'] ?? [];
        $out = [];
        foreach ($rows as $id => $pivot) {
            $out[(int) $id] = [
                'quantity' => ($pivot['quantity'] ?? null) ?: '1',
                'drop_rate' => isset($pivot['drop_rate']) ? rtrim((string) $pivot['drop_rate'], '%') : null,
            ];
        }

        return $out;
    }

    private function normalizeToken(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $s = strtolower(str_replace([' ', ','], ['', '.'], trim((string) $value)));

        return $s === '' ? null : $s;
    }
}
