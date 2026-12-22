<?php

declare(strict_types=1);

namespace App\Services\PlayLog;

use App\Models\User;

/**
 * Palette de bulles du journal : clés persistées, classes Tailwind côté client.
 *
 * @example PlayLogColorPalette::normalize('red-800')
 */
final class PlayLogColorPalette
{
    /** @var list<string> */
    public const KEYS = [
        'slate-800',
        'red-800',
        'orange-800',
        'amber-800',
        'lime-800',
        'green-800',
        'teal-800',
        'cyan-800',
        'sky-800',
        'blue-800',
        'indigo-800',
        'violet-800',
        'purple-800',
        'fuchsia-800',
        'pink-800',
        'rose-800',
    ];

    public const DEFAULT = 'slate-800';

    /**
     * @example PlayLogColorPalette::isValid('blue-800')
     */
    public static function isValid(?string $key): bool
    {
        return is_string($key) && in_array($key, self::KEYS, true);
    }

    /**
     * @example PlayLogColorPalette::normalize('nope') // 'slate-800'
     */
    public static function normalize(?string $key): string
    {
        return self::isValid($key) ? (string) $key : self::DEFAULT;
    }

    /**
     * Couleur choisie, sinon une teinte distincte parmi les membres du scénario.
     *
     * @param  list<int>  $memberIds
     *
     * @example PlayLogColorPalette::resolve($user, [1, 4, 9])
     */
    public static function resolve(User $user, array $memberIds): string
    {
        if (self::isValid($user->play_log_color ?? null)) {
            return (string) $user->play_log_color;
        }

        $ids = array_values(array_unique(array_map('intval', $memberIds)));
        sort($ids);
        $index = array_search((int) $user->id, $ids, true);
        if ($index === false || count($ids) < 2) {
            return self::DEFAULT;
        }

        return self::KEYS[$index % count(self::KEYS)];
    }
}
