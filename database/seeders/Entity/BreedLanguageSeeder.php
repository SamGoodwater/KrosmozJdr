<?php

declare(strict_types=1);

namespace Database\Seeders\Entity;

use App\Models\Entity\Breed;
use App\Models\Entity\Language;
use Illuminate\Database\Seeder;

/**
 * Langues de classe encore présentes au catalogue.
 *
 * Sram parle l’argot des brigandins. Éliotrope et Pandawa gardent leur langue de peuple.
 */
class BreedLanguageSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    private const CLASS_LANGUAGES = [
        'Sram' => ['Argot des brigandins'],
        'Eliotrope' => ['Eliotropien'],
        'Éliotrope' => ['Eliotropien'],
        'Pandawa' => ['Pandala'],
    ];

    public function run(): void
    {
        foreach (self::CLASS_LANGUAGES as $breedName => $languageNames) {
            $breed = Breed::query()->where('name', $breedName)->first();
            if ($breed === null) {
                continue;
            }
            $sync = [];
            $order = 0;
            foreach ($languageNames as $languageName) {
                $id = Language::query()->where('name', $languageName)->value('id');
                if ($id === null) {
                    continue;
                }
                $sync[(int) $id] = ['sort_order' => $order];
                $order++;
            }
            if ($sync !== []) {
                $breed->languages()->syncWithoutDetaching($sync);
            }
        }
    }
}
