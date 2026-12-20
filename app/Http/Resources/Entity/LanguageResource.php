<?php

namespace App\Http\Resources\Entity;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource légère pour le référentiel des langues (M2M breed / monster / PNJ / …).
 */
class LanguageResource extends JsonResource
{
    /**
     * Sérialise une langue, y compris les droits d’édition de la fiche.
     *
     * @return array<string, mixed>
     *
     * @example
     * (new LanguageResource($language))->toArray($request);
     */
    public function toArray(Request $request): array
    {
        $pivot = $this->resource?->pivot;
        $user = $request->user();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'color' => $this->color,
            'sort_order' => $pivot ? (int) ($pivot->sort_order ?? 0) : 0,
            'can' => [
                'update' => $user ? $user->can('update', $this->resource) : false,
                'delete' => $user ? $user->can('delete', $this->resource) : false,
                'view' => $user ? $user->can('view', $this->resource) : false,
            ],
        ];
    }
}
