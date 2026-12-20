<?php

declare(strict_types=1);

namespace App\Services\Creature;

use App\Models\Entity\Creature;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerApplier;
use App\Support\Npc\Career\NpcCareerResolver;
use App\Support\Npc\Career\NpcCareerRules;
use App\Support\Npc\Career\SpecializationProgressionCatalog;
use App\Support\Npc\NpcSheetMastery;

/**
 * Origines lisibles d’une maîtrise de compétence ou de sauvegarde.
 *
 * @example app(CreatureSheetMasteryOrigins::class)->forNpc($npc, 'save_intelligence_mastery', 4)
 */
final class CreatureSheetMasteryOrigins
{
    /**
     * @return list<array{text: string, future: bool}>
     */
    public function forNpc(Npc $npc, string $masteryColumn, int $level): array
    {
        $npc->loadMissing(['creature', 'breed', 'specialization']);
        $creature = $npc->creature;
        $lines = [];
        $sheetRank = NpcSheetMastery::rank($npc, $masteryColumn);
        if ($sheetRank !== null) {
            $lines[] = [
                'text' => 'Fiche : '.$this->rankLabel($sheetRank),
                'future' => false,
            ];
        }
        $breedRank = $npc->breed !== null ? (int) ($npc->breed->{$masteryColumn} ?? 0) : 0;
        if ($breedRank > 0) {
            $lines[] = [
                'text' => 'Classe '.$npc->breed->name.' : '.$this->rankLabel($breedRank),
                'future' => false,
            ];
        }

        if (is_array($npc->career)) {
            $presented = app(NpcCareerResolver::class)->present(
                NpcCareer::fromArray($npc->career),
                app(NpcCareerApplier::class)->context($npc),
            );
            $style = is_string($presented['style'] ?? null) ? (string) $presented['style'] : null;
            foreach ($presented['saves'] ?? [] as $save) {
                if (! is_array($save) || (string) ($save['column'] ?? '') !== $masteryColumn) {
                    continue;
                }
                $acquired = (int) ($save['acquired_level'] ?? 1);
                $lines[] = [
                    'text' => 'Niveau '.$acquired.' : '.$this->saveOriginLabel($npc, $masteryColumn, $acquired, $style),
                    'future' => $acquired > $level,
                ];
            }
            foreach ($presented['skills'] ?? [] as $skill) {
                if (! is_array($skill) || (string) ($skill['column'] ?? '') !== $masteryColumn) {
                    continue;
                }
                $acquired = (int) ($skill['acquired_level'] ?? 1);
                $rank = (int) ($skill['rank'] ?? 1);
                $lines[] = [
                    'text' => 'Niveau '.$acquired.' : '.$this->skillOriginLabel($acquired, $style).' · '.$this->rankLabel($rank),
                    'future' => $acquired > $level,
                ];
            }
        }

        if ($creature instanceof Creature) {
            $lines = [...$lines, ...$this->fromCreatureLinks($creature, $masteryColumn)];
        }

        return $this->unique($lines);
    }

    /**
     * @return list<array{text: string, future: bool}>
     */
    public function forMonster(Monster $monster, string $masteryColumn): array
    {
        $rank = (int) ($monster->{$masteryColumn} ?? 0);
        $lines = [];
        if ($rank > 0) {
            $lines[] = [
                'text' => 'Fiche du monstre : '.$this->rankLabel($rank),
                'future' => false,
            ];
        }
        if ($monster->creature instanceof Creature) {
            $lines = [...$lines, ...$this->fromCreatureLinks($monster->creature, $masteryColumn)];
        }

        return $this->unique($lines);
    }

    private function saveOriginLabel(Npc $npc, string $saveColumn, int $acquired, ?string $style): string
    {
        $progression = app(SpecializationProgressionCatalog::class)->forSpecialization($npc->specialization);
        $offer = is_array($progression['levels'][$acquired] ?? null) ? $progression['levels'][$acquired] : [];
        if (($offer['save'] ?? null) === $saveColumn) {
            return 'spécialisation '.($npc->specialization?->name ?? '');
        }
        if ($style !== null && ($offer['style_saves'][$style] ?? null) === $saveColumn) {
            return 'style '.$this->styleName($progression, $style);
        }

        return 'choix de carrière';
    }

    private function skillOriginLabel(int $acquired, ?string $style): string
    {
        if ($acquired >= 3 && $style !== null) {
            return 'choix de spécialisation et de style';
        }

        return 'choix de spécialisation';
    }

    /**
     * @param  array<string, mixed>|null  $progression
     */
    private function styleName(?array $progression, string $style): string
    {
        foreach ($progression['styles'] ?? [] as $row) {
            if (is_array($row) && ($row['slug'] ?? '') === $style) {
                return (string) ($row['name'] ?? $style);
            }
        }

        return $style;
    }

    /**
     * @return list<array{text: string, future: bool}>
     */
    private function fromCreatureLinks(Creature $creature, string $masteryColumn): array
    {
        $creature->loadMissing(['items.panoplies', 'creatureTraits', 'capabilities', 'spells']);
        $needles = $this->needles($masteryColumn);
        $lines = [];

        foreach ($creature->items as $item) {
            $bonuses = is_array($item->effect) ? $item->effect : [];
            $hit = false;
            foreach ($bonuses as $key => $amount) {
                if (! is_string($key) || (int) $amount === 0) {
                    continue;
                }
                if ($key === $masteryColumn || str_contains($key, $masteryColumn)) {
                    $hit = true;
                    break;
                }
            }
            if (! $hit && ! $this->textMentions((string) $item->name.' '.(string) ($item->description ?? ''), $needles)) {
                continue;
            }
            $panoply = $item->panoplies->first();
            $lines[] = [
                'text' => $panoply !== null
                    ? 'Panoplie '.$panoply->name.' · '.$item->name
                    : 'Équipement '.$item->name,
                'future' => false,
            ];
        }

        foreach ($creature->creatureTraits as $trait) {
            if ($this->textMentions((string) $trait->name.' '.(string) ($trait->description ?? ''), $needles)) {
                $lines[] = ['text' => 'Trait '.$trait->name, 'future' => false];
            }
        }
        foreach ($creature->capabilities as $capability) {
            $blob = (string) $capability->name.' '.(string) ($capability->effect ?? '').' '.(string) ($capability->description ?? '');
            if ($this->textMentions($blob, $needles)) {
                $lines[] = ['text' => 'Capacité '.$capability->name, 'future' => false];
            }
        }
        foreach ($creature->spells as $spell) {
            $blob = (string) $spell->name.' '.(string) ($spell->effect ?? '').' '.(string) ($spell->description ?? '');
            if ($this->textMentions($blob, $needles)) {
                $lines[] = ['text' => 'Sort '.$spell->name, 'future' => false];
            }
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    private function needles(string $masteryColumn): array
    {
        $label = NpcCareerRules::skillLabel($masteryColumn);
        $needles = [$masteryColumn, $label];
        foreach (NpcCareerRules::SAVE_BY_ABILITY as $ability => $column) {
            if ($column === $masteryColumn) {
                $needles[] = 'sauvegarde '.$ability;
                $needles[] = 'jet de '.$ability;
            }
        }

        return array_values(array_filter($needles, static fn (string $needle): bool => $needle !== ''));
    }

    /**
     * @param  list<string>  $needles
     */
    private function textMentions(string $text, array $needles): bool
    {
        $haystack = mb_strtolower($text);
        if ($haystack === '' || (! str_contains($haystack, 'maîtrise') && ! str_contains($haystack, 'maitrise') && ! str_contains($haystack, 'expertise') && ! str_contains($haystack, 'sauvegarde'))) {
            return false;
        }
        foreach ($needles as $needle) {
            if ($needle !== '' && str_contains($haystack, mb_strtolower($needle))) {
                return true;
            }
        }

        return false;
    }

    private function rankLabel(int $rank): string
    {
        return $rank >= 2 ? 'expertise' : 'maîtrise';
    }

    /**
     * @param  list<array{text: string, future: bool}>  $lines
     * @return list<array{text: string, future: bool}>
     */
    private function unique(array $lines): array
    {
        $seen = [];
        $out = [];
        foreach ($lines as $line) {
            $key = $line['text'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $line;
        }

        return $out;
    }
}
