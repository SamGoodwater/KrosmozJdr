<?php

declare(strict_types=1);

namespace Database\Seeders\Entity;

use App\Services\Seeder\Resource\ApplyPlayableResourceDescriptions;
use App\Services\Seeder\Resource\ApplyPlayableResourceKamasPricing;
use App\Services\Seeder\Resource\MarkPlayableItemRecipeResources;
use App\Support\Seeder\SeedMode;
use Illuminate\Database\Seeder;

/**
 * Marque jouables les ressources des recettes d’équipements / consommables déjà
 * utilisables, pose les descriptions du catalogue de ton, puis le prix JDR
 * (prix Dofus × niveau / 5, min 1).
 *
 * Ne tourne qu’en mode overwrite : ces opérations modifient des fiches existantes.
 */
class ResourceSeeder extends Seeder
{
    public function run(): void
    {
        if (! SeedMode::overwrite()) {
            $this->command?->info(
                '  ResourceSeeder : ignoré (création seule ; passez --overwrite pour marquer jouables / prix JDR).'
            );

            return;
        }

        $playable = app(MarkPlayableItemRecipeResources::class)->mark();
        $described = app(ApplyPlayableResourceDescriptions::class)->apply();
        $priced = app(ApplyPlayableResourceKamasPricing::class)->apply();

        $this->command?->info(sprintf(
            '  ResourceSeeder : %d ressource(s) passée(s) en jouable, %d description(s) posée(s), %d prix JDR ajusté(s).',
            $playable,
            $described,
            $priced
        ));
    }
}
