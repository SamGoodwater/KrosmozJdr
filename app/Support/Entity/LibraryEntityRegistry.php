<?php

declare(strict_types=1);

namespace App\Support\Entity;

use App\Models\Entity\Capability;
use App\Models\Entity\Condition;
use App\Models\Entity\Consumable;
use App\Models\Entity\Item;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Models\Entity\Panoply;
use App\Models\Entity\Spell;
use Illuminate\Database\Eloquent\Model;

/**
 * Types d’entités qui peuvent vivre dans le grimoire (fiches privées MJ).
 *
 * @example LibraryEntityRegistry::supports('spells'); // true
 */
final class LibraryEntityRegistry
{
    /** @var array<string, class-string<Model>> */
    public const TYPES = [
        'npcs' => Npc::class,
        'monsters' => Monster::class,
        'items' => Item::class,
        'panoplies' => Panoply::class,
        'capabilities' => Capability::class,
        'spells' => Spell::class,
        'conditions' => Condition::class,
        'consumables' => Consumable::class,
    ];

    public static function supports(string $entityType): bool
    {
        return isset(self::TYPES[self::normalize($entityType)]);
    }

    public static function supportsModel(Model $model): bool
    {
        return in_array($model::class, self::TYPES, true);
    }

    /**
     * @return class-string<Model>|null
     */
    public static function modelClass(string $entityType): ?string
    {
        return self::TYPES[self::normalize($entityType)] ?? null;
    }

    public static function typeForModel(Model $model): ?string
    {
        $found = array_search($model::class, self::TYPES, true);

        return is_string($found) ? $found : null;
    }

    public static function normalize(string $entityType): string
    {
        return match (trim($entityType)) {
            'npc' => 'npcs',
            'monster' => 'monsters',
            'item' => 'items',
            'panoply' => 'panoplies',
            'capability' => 'capabilities',
            'spell' => 'spells',
            'condition' => 'conditions',
            'consumable' => 'consumables',
            default => trim($entityType),
        };
    }

    /**
     * @return list<string>
     */
    public static function typeKeys(): array
    {
        return array_keys(self::TYPES);
    }
}
