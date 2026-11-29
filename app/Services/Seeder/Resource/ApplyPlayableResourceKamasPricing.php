<?php

declare(strict_types=1);

namespace App\Services\Seeder\Resource;

use App\Models\Entity\Resource;
use App\Support\KamasAmount;
use Illuminate\Support\Facades\File;

/**
 * Prix JDR d’une ressource jouable : max(1, round(prix_Dofus × niveau / 5)).
 *
 * Un prix Dofus à 0 est traité comme 1 kama avant le calcul. Les bases Dofus sont
 * mémorisées dans un JSON pour que le seeder reste idempotent.
 *
 * @example $n = app(ApplyPlayableResourceKamasPricing::class)->apply();
 */
final class ApplyPlayableResourceKamasPricing
{
    public const MINIMUM_KAMAS = 1;

    public const BASELINE_PATH = 'database/seeders/data/entities/resources/dofus-price-baselines.json';

    /**
     * @return int Nombre de fiches dont le prix a changé
     */
    public function apply(): int
    {
        $baselines = $this->baselines();
        $dirtyBaselines = false;
        $updated = 0;

        Resource::query()
            ->where('state', Resource::STATE_PLAYABLE)
            ->whereNotNull('dofusdb_id')
            ->orderBy('id')
            ->chunkById(200, function ($resources) use (&$baselines, &$dirtyBaselines, &$updated): void {
                foreach ($resources as $resource) {
                    $key = (string) $resource->dofusdb_id;
                    if ($key === '') {
                        continue;
                    }

                    if (! array_key_exists($key, $baselines)) {
                        // Premier passage : le prix en base est encore le prix Dofus (ou 1).
                        $baselines[$key] = max(self::MINIMUM_KAMAS, KamasAmount::parse($resource->price));
                        $dirtyBaselines = true;
                    }

                    $next = self::pricedFromBaseline((int) $baselines[$key], (int) $resource->level);
                    if ((string) $resource->price === (string) $next) {
                        continue;
                    }

                    Resource::query()->whereKey($resource->id)->update(['price' => (string) $next]);
                    $updated++;
                }
            });

        if ($dirtyBaselines) {
            $this->writeBaselines($baselines);
        }

        return $updated;
    }

    /**
     * @return array<string, int>
     */
    public function baselines(): array
    {
        $path = base_path(self::BASELINE_PATH);
        if (! File::exists($path)) {
            return [];
        }

        $decoded = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        $out = [];
        foreach ($decoded as $id => $price) {
            if (! is_numeric($price)) {
                continue;
            }
            $out[(string) $id] = max(self::MINIMUM_KAMAS, (int) $price);
        }

        return $out;
    }

    /**
     * @param  array<string, int>  $baselines
     */
    private function writeBaselines(array $baselines): void
    {
        ksort($baselines, SORT_STRING);
        $path = base_path(self::BASELINE_PATH);
        File::ensureDirectoryExists(dirname($path));
        File::put(
            $path,
            json_encode($baselines, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n"
        );
    }

    public static function pricedFromBaseline(int $dofusPrice, int $level): int
    {
        $dofus = max(self::MINIMUM_KAMAS, $dofusPrice);
        $level = max(1, $level);

        return max(self::MINIMUM_KAMAS, (int) round($dofus * $level / 5));
    }

    /**
     * Retrouve un prix Dofus plausible à partir d’un prix JDR déjà appliqué.
     *
     * Utile si le fichier baselines a été perdu après un premier passage.
     */
    public static function inferBaselineFromPriced(int $priced, int $level): int
    {
        $priced = max(self::MINIMUM_KAMAS, $priced);
        $level = max(1, $level);
        $guess = max(self::MINIMUM_KAMAS, (int) round($priced * 5 / $level));

        if (self::pricedFromBaseline($guess, $level) === $priced) {
            return $guess;
        }

        for ($delta = 1; $delta <= 20; $delta++) {
            foreach ([$guess - $delta, $guess + $delta] as $candidate) {
                if ($candidate < 1) {
                    continue;
                }
                if (self::pricedFromBaseline($candidate, $level) === $priced) {
                    return $candidate;
                }
            }
        }

        return $guess;
    }

    /**
     * Reconstruit les baselines depuis des prix JDR déjà en base (fichier perdu).
     *
     * @return int Nombre de baselines écrites
     */
    public function rebuildBaselinesFromCurrentPrices(): int
    {
        $baselines = [];
        Resource::query()
            ->where('state', Resource::STATE_PLAYABLE)
            ->whereNotNull('dofusdb_id')
            ->orderBy('id')
            ->chunkById(200, function ($resources) use (&$baselines): void {
                foreach ($resources as $resource) {
                    $key = (string) $resource->dofusdb_id;
                    if ($key === '') {
                        continue;
                    }
                    $baselines[$key] = self::inferBaselineFromPriced(
                        max(self::MINIMUM_KAMAS, KamasAmount::parse($resource->price)),
                        max(1, (int) $resource->level)
                    );
                }
            });

        $this->writeBaselines($baselines);

        return count($baselines);
    }

    /**
     * Plancher simple à l’enregistrement (évite 0 après un scrap) sans réappliquer la formule.
     */
    public static function clampPriceOnResource(Resource $resource): void
    {
        if ($resource->state !== Resource::STATE_PLAYABLE) {
            return;
        }
        if (KamasAmount::parse($resource->price) < self::MINIMUM_KAMAS) {
            $resource->price = (string) self::MINIMUM_KAMAS;
        }
    }
}

