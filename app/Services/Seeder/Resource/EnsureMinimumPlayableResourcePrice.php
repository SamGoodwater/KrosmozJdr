<?php

declare(strict_types=1);

namespace App\Services\Seeder\Resource;

/**
 * @deprecated Utiliser {@see ApplyPlayableResourceKamasPricing}.
 */
final class EnsureMinimumPlayableResourcePrice
{
    public const MINIMUM_KAMAS = ApplyPlayableResourceKamasPricing::MINIMUM_KAMAS;

    public function apply(int $minimum = self::MINIMUM_KAMAS): int
    {
        return app(ApplyPlayableResourceKamasPricing::class)->apply();
    }

    public static function clampPriceOnResource(\App\Models\Entity\Resource $resource): void
    {
        ApplyPlayableResourceKamasPricing::clampPriceOnResource($resource);
    }
}
