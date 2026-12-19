<?php

declare(strict_types=1);

namespace App\Support\Spell;

use App\Models\Entity\Spell;

/**
 * Image d’affichage d’un sort : la sienne, sinon celle d’un sort Dofus du même nom.
 *
 * Les sorts de classe JDR (`official_id` `jdr:…`) n’ont souvent pas d’icône locale.
 *
 * @example SpellImageFallback::displayUrl($spell)
 */
final class SpellImageFallback
{
    /** @var array<string, array{image: string, image_filter: mixed}>|null */
    private static ?array $donorsByName = null;

    /**
     * URL d’icône à afficher, ou null si aucune source.
     *
     * @example SpellImageFallback::displayUrl($spell)
     */
    public static function displayUrl(Spell $spell): ?string
    {
        $own = self::filledImage($spell->image);
        if ($own !== null) {
            return $own;
        }

        return self::donor($spell)['image'] ?? null;
    }

    /**
     * Filtre CSS d’icône : celui du sort, sinon celui du donneur d’image.
     *
     * @example SpellImageFallback::displayFilter($spell)
     */
    public static function displayFilter(Spell $spell): mixed
    {
        if (self::filledImage($spell->image) !== null) {
            return $spell->image_filter;
        }

        return self::donor($spell)['image_filter'] ?? $spell->image_filter;
    }

    /**
     * Vide le cache requête (tests).
     *
     * @example SpellImageFallback::flush()
     */
    public static function flush(): void
    {
        self::$donorsByName = null;
    }

    /**
     * @return array{image: string, image_filter: mixed}|null
     */
    private static function donor(Spell $spell): ?array
    {
        $name = trim((string) $spell->name);
        if ($name === '') {
            return null;
        }

        return self::donors()[$name] ?? null;
    }

    /**
     * @return array<string, array{image: string, image_filter: mixed}>
     */
    private static function donors(): array
    {
        if (self::$donorsByName !== null) {
            return self::$donorsByName;
        }

        $map = [];
        $query = Spell::query()
            ->whereNotNull('image')
            ->where('image', '!=', '')
            ->orderBy('id');

        foreach ($query->get(['id', 'name', 'image', 'image_filter', 'official_id']) as $donor) {
            $name = trim((string) $donor->name);
            $image = self::filledImage($donor->image);
            if ($name === '' || $image === null) {
                continue;
            }
            $isJdr = is_string($donor->official_id) && str_starts_with($donor->official_id, 'jdr:');
            if (isset($map[$name]) && ($map[$name]['jdr'] === false || $isJdr)) {
                continue;
            }
            $map[$name] = [
                'image' => $image,
                'image_filter' => $donor->image_filter,
                'jdr' => $isJdr,
            ];
        }

        self::$donorsByName = [];
        foreach ($map as $name => $row) {
            self::$donorsByName[$name] = [
                'image' => $row['image'],
                'image_filter' => $row['image_filter'],
            ];
        }

        return self::$donorsByName;
    }

    private static function filledImage(mixed $image): ?string
    {
        if (! is_string($image)) {
            return null;
        }
        $trimmed = trim($image);

        return $trimmed === '' ? null : $trimmed;
    }
}
