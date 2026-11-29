<?php

declare(strict_types=1);

namespace App\Http\Requests\Capability;

use App\Models\Entity\Capability;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Synchronisation complète des paliers d’une capacité.
 *
 * @example PUT /api/capabilities/{id}/degrees { degrees: [{ required_level: 5, pa: "2" }] }
 */
class SyncCapabilityDegreesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $capability = $this->route('capability');

        return $capability instanceof Capability
            && $this->user()?->can('update', $capability) === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'degrees' => ['present', 'array'],
            'degrees.*.id' => ['nullable', 'integer', 'exists:capability_degrees,id'],
            'degrees.*.required_level' => ['required', 'integer', 'min:1', 'max:65535'],
            'degrees.*.pa' => ['nullable', 'string', 'max:64'],
            'degrees.*.pa_from_wakfu_reserve' => ['nullable', 'boolean'],
            'degrees.*.po' => ['nullable', 'string', 'max:64'],
            'degrees.*.po_editable' => ['nullable', 'boolean'],
            'degrees.*.time_before_use_again' => ['nullable', 'string', 'max:255'],
            'degrees.*.casting_time' => ['nullable', 'string', 'max:255'],
            'degrees.*.duration' => ['nullable', 'string', 'max:255'],
            'degrees.*.ritual_available' => ['nullable', 'boolean'],
            'degrees.*.powerful' => ['nullable', 'string', 'max:255'],
            'degrees.*.effect' => ['nullable', 'string'],
            'degrees.*.note' => ['nullable', 'string', 'max:255'],
            'degrees.*.inherits_conditions' => ['nullable', 'boolean'],
            'degrees.*.condition_ids' => ['nullable', 'array'],
            'degrees.*.condition_ids.*' => ['integer', 'exists:conditions,id'],
        ];
    }
}
