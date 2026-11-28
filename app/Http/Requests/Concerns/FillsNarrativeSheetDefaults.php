<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Complète slug, visibilité et avancement quand le formulaire court ne les envoie pas.
 */
trait FillsNarrativeSheetDefaults
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    protected function fillNarrativeSheetDefaults(string $modelClass): void
    {
        $merge = [];

        if (! $this->filled('slug') && $this->filled('name')) {
            $merge['slug'] = $this->uniqueNarrativeSlug($modelClass, (string) $this->input('name'));
        }

        if (! $this->exists('is_public')) {
            $merge['is_public'] = false;
        }

        if (! $this->exists('progress_state') || $this->input('progress_state') === '' || $this->input('progress_state') === null) {
            $merge['progress_state'] = 0;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function uniqueNarrativeSlug(string $modelClass, string $name): string
    {
        $base = Str::slug($name) ?: 'fiche';
        $slug = $base;
        $suffix = 2;

        while ($modelClass::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
