<?php

declare(strict_types=1);

namespace App\Services\PlayLog;

use App\Models\Entity\Creature;
use App\Services\Creature\CreatureTemporaryEffectService;
use App\Services\Creature\Runtime\CreatureRuntimeStatsService;
use App\Support\Profile\ProfileMasteryColumns;
use InvalidArgumentException;

/**
 * Relit le bonus de fiche côté serveur pour un jet 1d20.
 *
 * @example $resolver->resolve($creature, 'skill', 'perception_creature', 4)
 */
final class PlayLogSheetBonus
{
    /** @var array<string, string> */
    private const ABILITY_MODIFIERS = [
        'strong' => 'modifier_strength_creature',
        'intel' => 'modifier_intelligence_creature',
        'agi' => 'modifier_agility_creature',
        'chance' => 'modifier_chance_creature',
        'vitality' => 'modifier_vitality_creature',
        'sagesse' => 'modifier_wisdom_creature',
        'modifier_strength_creature' => 'modifier_strength_creature',
        'modifier_intelligence_creature' => 'modifier_intelligence_creature',
        'modifier_agility_creature' => 'modifier_agility_creature',
        'modifier_chance_creature' => 'modifier_chance_creature',
        'modifier_vitality_creature' => 'modifier_vitality_creature',
        'modifier_wisdom_creature' => 'modifier_wisdom_creature',
    ];

    /** @var array<string, string> */
    private const ABILITY_SAVES = [
        'strong' => 'save_strength_creature',
        'intel' => 'save_intelligence_creature',
        'agi' => 'save_agility_creature',
        'chance' => 'save_chance_creature',
        'vitality' => 'save_vitality_creature',
        'sagesse' => 'save_wisdom_creature',
        'save_strength_creature' => 'save_strength_creature',
        'save_intelligence_creature' => 'save_intelligence_creature',
        'save_agility_creature' => 'save_agility_creature',
        'save_chance_creature' => 'save_chance_creature',
        'save_vitality_creature' => 'save_vitality_creature',
        'save_wisdom_creature' => 'save_wisdom_creature',
    ];

    public function __construct(
        private readonly CreatureRuntimeStatsService $runtime,
        private readonly CreatureTemporaryEffectService $temporaryEffects,
    ) {}

    /**
     * @return array{bonus: int, key: string, entity: string, death_save: bool}
     *
     * @example $this->resolve($creature, 'initiative', 'ini', null)
     */
    public function resolve(Creature $creature, string $source, ?string $key, ?int $level): array
    {
        $creature->loadMissing(['npc', 'monster']);
        $entity = $creature->npc !== null ? 'npc' : 'monster';
        $source = strtolower(trim($source));

        if ($source === 'death_save') {
            return [
                'bonus' => 0,
                'key' => 'death_save',
                'entity' => $entity,
                'death_save' => true,
            ];
        }

        $runtimeKey = $this->runtimeKey($source, $key);
        $stats = $this->runtime->resolve(
            $creature,
            $entity,
            $this->temporaryEffects->ephemeralValues($creature),
            $level,
        );
        $bonus = $this->totalFromStats($stats, $runtimeKey, $level);
        if ($bonus === null) {
            foreach ($this->fallbackKeys($runtimeKey) as $alias) {
                $bonus = $this->totalFromStats($stats, $alias, $level);
                if ($bonus !== null) {
                    break;
                }
            }
        }
        if ($bonus === null) {
            throw new InvalidArgumentException('Bonus introuvable pour ce jet.');
        }

        return [
            'bonus' => (int) round($bonus),
            'key' => $runtimeKey,
            'entity' => $entity,
            'death_save' => false,
        ];
    }

    public function runtimeKey(string $source, ?string $key): string
    {
        $source = strtolower(trim($source));
        $raw = is_string($key) ? trim($key) : '';

        return match ($source) {
            'characteristic' => $this->requireMapped(self::ABILITY_MODIFIERS, $raw, 'caractéristique'),
            'save' => $this->requireMapped(self::ABILITY_SAVES, $raw, 'sauvegarde'),
            'skill' => $this->skillKey($raw),
            'initiative' => 'initiative_creature',
            'touch' => 'hit_bonus_creature',
            default => throw new InvalidArgumentException('Source de jet inconnue.'),
        };
    }

    /**
     * @param  array<string, mixed>  $stats
     */
    private function totalFromStats(array $stats, string $runtimeKey, ?int $level): ?float
    {
        $levels = is_array($stats['levels'] ?? null) ? $stats['levels'] : [];
        if ($levels !== []) {
            $match = null;
            if ($level !== null) {
                foreach ($levels as $entry) {
                    if (is_array($entry) && (int) ($entry['level'] ?? 0) === $level) {
                        $match = $entry;
                        break;
                    }
                }
            }
            $match ??= is_array($levels[0] ?? null) ? $levels[0] : null;
            $row = is_array($match['characteristics'][$runtimeKey] ?? null)
                ? $match['characteristics'][$runtimeKey]
                : null;
            $fromLevel = $this->numericTotal($row);
            if ($fromLevel !== null) {
                return $fromLevel;
            }
        }

        $computed = is_array($stats['computed'][$runtimeKey] ?? null) ? $stats['computed'][$runtimeKey] : null;

        return $this->numericTotal($computed);
    }

    /**
     * @param  array<string, mixed>|null  $row
     */
    private function numericTotal(?array $row): ?float
    {
        if ($row === null) {
            return null;
        }
        $raw = $row['total'] ?? $row['value'] ?? null;
        if (! is_numeric($raw)) {
            return null;
        }

        return (float) $raw;
    }

    /**
     * @param  array<string, string>  $map
     */
    private function requireMapped(array $map, string $key, string $label): string
    {
        if ($key === '' || ! isset($map[$key])) {
            throw new InvalidArgumentException('Clé de '.$label.' invalide.');
        }

        return $map[$key];
    }

    private function skillKey(string $key): string
    {
        if ($key === '') {
            throw new InvalidArgumentException('Clé de compétence invalide.');
        }
        if (str_ends_with($key, '_creature') && $this->isKnownSkill($key)) {
            return $key;
        }
        if (str_ends_with($key, '_mastery')) {
            $mapped = substr($key, 0, -strlen('_mastery')).'_creature';
            if ($this->isKnownSkill($mapped)) {
                return $mapped;
            }
        }
        $candidate = $key.'_creature';
        if ($this->isKnownSkill($candidate)) {
            return $candidate;
        }

        throw new InvalidArgumentException('Clé de compétence invalide.');
    }

    /**
     * @return list<string>
     */
    private function fallbackKeys(string $runtimeKey): array
    {
        return match ($runtimeKey) {
            'initiative_creature' => ['ini'],
            'hit_bonus_creature' => ['touch'],
            default => [],
        };
    }

    private function isKnownSkill(string $key): bool
    {
        foreach (ProfileMasteryColumns::SKILL_COLUMNS as $column) {
            $skill = substr($column, 0, -strlen('_mastery')).'_creature';
            if ($skill === $key) {
                return true;
            }
        }

        return false;
    }
}
