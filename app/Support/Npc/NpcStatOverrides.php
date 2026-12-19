<?php

declare(strict_types=1);

namespace App\Support\Npc;

use App\Models\Entity\Npc;
use App\Support\Creature\CreatureComposableColumns;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerApplier;
use App\Support\Npc\Career\NpcCareerResolver;
use App\Support\Npc\Career\NpcCareerRules;

/**
 * Écarts de caractéristiques d’un PNJ : colonnes que la carrière ne réécrit plus.
 *
 * @example NpcStatOverrides::columns($npc) // ['strong', 'strong_context']
 */
final class NpcStatOverrides
{
    /**
     * @return list<string>
     */
    public static function trackedColumns(): array
    {
        $columns = [];
        foreach (NpcCareerRules::ABILITIES as $ability) {
            $columns[] = $ability;
            $columns[] = CreatureComposableColumns::contextColumn($ability);
        }

        return $columns;
    }

    /**
     * @return list<string>
     */
    public static function columns(Npc $npc): array
    {
        $raw = $npc->stat_overrides;
        if (! is_array($raw)) {
            return [];
        }

        $allowed = array_flip(self::trackedColumns());
        $kept = [];
        foreach ($raw as $column) {
            if (is_string($column) && isset($allowed[$column])) {
                $kept[$column] = $column;
            }
        }

        return array_values($kept);
    }

    public static function isOverridden(Npc $npc, string $column): bool
    {
        return in_array($column, self::columns($npc), true);
    }

    /**
     * Recalcule la liste d’écarts après une sauvegarde.
     *
     * Un champ soumis qui diffère du calcul de carrière devient un écart.
     * Un champ non soumis garde son statut. Revenir à la valeur légitime retire l’écart.
     *
     * @param  array<string, mixed>  $submitted
     */
    public static function refresh(Npc $npc, array $submitted): void
    {
        $creature = $npc->creature;
        if ($creature === null || ! is_array($npc->career)) {
            return;
        }

        $legitimate = self::legitimatePayload($npc);
        $previous = array_fill_keys(self::columns($npc), true);
        $next = [];

        foreach (NpcCareerRules::ABILITIES as $ability) {
            $context = CreatureComposableColumns::contextColumn($ability);
            $touched = array_key_exists($ability, $submitted) || array_key_exists($context, $submitted);
            $was = isset($previous[$ability]) || isset($previous[$context]);
            $matches = self::same($creature->{$ability}, $legitimate[$ability] ?? null)
                && self::same($creature->{$context}, $legitimate[$context] ?? null);

            if ($matches) {
                continue;
            }
            if ($touched || $was) {
                $next[] = $ability;
                $next[] = $context;
            }
        }

        $npc->stat_overrides = $next === [] ? null : array_values(array_unique($next));
        $npc->save();
    }

    /**
     * Totaux / contextes que la carrière écrirait au niveau actuel.
     *
     * @return array<string, string|null>
     */
    public static function legitimatePayload(Npc $npc): array
    {
        if (! is_array($npc->career)) {
            return [];
        }

        $resolver = app(NpcCareerResolver::class);
        $presented = $resolver->present(
            NpcCareer::fromArray($npc->career),
            app(NpcCareerApplier::class)->context($npc),
        );
        $level = (int) ($npc->creature?->level ?? 1);
        $active = $resolver->active($presented, $level > 0 ? $level : 1);
        $payload = [];
        foreach (NpcCareerRules::ABILITIES as $ability) {
            $cell = $active['scores'][$ability] ?? null;
            $context = CreatureComposableColumns::contextColumn($ability);
            if (! is_array($cell)) {
                $payload[$ability] = null;
                $payload[$context] = null;

                continue;
            }
            if (($cell['forced'] ?? false) === true) {
                $payload[$ability] = (string) $cell['value'];
                $payload[$context] = null;
            } else {
                $payload[$ability] = null;
                $delta = (int) $cell['value'] - 8;
                $payload[$context] = $delta === 0 ? null : (string) $delta;
            }
        }

        return $payload;
    }

    private static function same(mixed $stored, mixed $legitimate): bool
    {
        $left = $stored === null || $stored === '' ? null : (string) $stored;
        $right = $legitimate === null || $legitimate === '' ? null : (string) $legitimate;

        return $left === $right;
    }
}
