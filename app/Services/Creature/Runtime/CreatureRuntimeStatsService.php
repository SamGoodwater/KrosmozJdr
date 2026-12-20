<?php

declare(strict_types=1);

namespace App\Services\Creature\Runtime;

use App\Enums\CharacteristicNature;
use App\Models\Characteristic;
use App\Models\CharacteristicCreature;
use App\Models\Entity\Creature;
use App\Models\Entity\CreatureTrait;
use App\Models\Entity\Item;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Services\Characteristic\Domain\LevelDomainResolver;
use App\Services\Characteristic\Formula\FormulaConfigDecoder;
use App\Services\Characteristic\Formula\FormulaExpressionParser;
use App\Services\Characteristic\Formula\FormulaResolutionService;
use App\Services\Characteristic\Formula\FormulaVariableResolver;
use App\Services\Characteristic\Formula\SafeExpressionEvaluator;
use App\Services\Characteristic\Getter\CharacteristicGetterService;
use App\Support\Creature\CreatureComposableColumns;
use App\Support\Entity\KrosmozEquipmentBonusKey;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerApplier;
use App\Support\Npc\Career\NpcCareerResolver;
use App\Support\Npc\Career\NpcCareerScoreBase;
use App\Support\Profile\ProfileMasteryColumns;
use Illuminate\Support\Collection;

/**
 * Calcule les caractéristiques d'une créature niveau par niveau : base + objets + contexte,
 * avec priorité au total explicite stocké en colonne.
 *
 * Les termes de nature `buff_debuff` (`*_consumable`, `*_spell`) sont éphémères : la partie permanente
 * est évaluée avec ces termes à 0, bornée si la caractéristique a une limite absolue, puis la part
 * éphémère s'ajoute sans borne.
 *
 * @example $stats->resolve($npc, 'npc', ['initiative_spell' => 2])['levels'][0]['characteristics']['initiative_creature']['ephemeral'] // 2.0
 *
 * @see docs/features/characteristics/COMPUTED_VALUES.md
 */
final class CreatureRuntimeStatsService
{
    public function __construct(
        private readonly CharacteristicGetterService $getter,
        private readonly FormulaResolutionService $formulas,
        private readonly FormulaExpressionParser $expressionParser,
        private readonly LevelDomainResolver $levelDomain,
        private readonly CreatureVariableMapBuilder $variableMapBuilder,
        private readonly CreatureItemBonusAggregator $itemBonusAggregator,
        private readonly CreaturePanoplyBonusAggregator $panoplyBonusAggregator,
        private readonly CreatureAggregatedItemBonusLimiter $itemBonusLimiter,
        private readonly CreatureObjectBonusToCreatureVariables $objectBonusMerger,
        private readonly ProfileMasteryResolver $profileMasteryResolver,
        private readonly NpcCareerScoreBase $careerScores,
        private readonly CreatureDegreeBonusAggregator $degreeBonusAggregator,
        private readonly NpcCareerResolver $careerResolver,
        private readonly NpcCareerApplier $careerApplier,
    ) {}

    /** @var array<string, mixed>|null */
    private ?array $npcCareerPresentedMemo = null;

    private ?int $npcCareerPresentedId = null;

    /** @var list<string>|null */
    private ?array $ephemeralKeysMemo = null;

    /**
     * Valeurs fixes : pas de formule de progression. Le défaut ne s’ajoute pas à un bonus.
     *
     * @var list<string>
     */
    private const FIXED_COMBAT_STAT_KEYS = [
        'action_points_creature',
        'movement_points_creature',
        'range_creature',
        'summoning_creature',
    ];

    /**
     * @param  array<string, int|float>  $ephemeralValues  Valeurs des buffs actifs (clé buff_debuff => valeur), vide hors combat
     * @return array{
     *   entity: string,
     *   default_level: int,
     *   levels: list<array{level: int, characteristics: array<string, array<string, mixed>>, variables: array<string, float|int>}>,
     *   variables: array<string, float|int>,
     *   computed: array<string, array<string, mixed>>,
     *   unresolved_computed_keys: list<string>,
     *   items: array{aggregated: array<string, int>, lines: list<array{item_id: int, name: string, quantity: int, bonuses: array<string, int>}>}
     * }
     */
    public function resolve(
        Creature $creature,
        string $entity = 'monster',
        array $ephemeralValues = [],
        ?int $levelOverride = null
    ): array {
        if (! in_array($entity, ['monster', 'class', 'npc'], true)) {
            $entity = 'monster';
        }

        $this->npcCareerPresentedMemo = null;
        $this->npcCareerPresentedId = null;

        $creature->loadMissing([
            'items.panoplies.items.itemType',
            'creatureTraits.degrees.effects.subEffect',
            'conditions.degrees.effects.subEffect',
            'npc',
        ]);

        $levels = $levelOverride !== null
            ? [max(LevelDomainResolver::MIN_PLAYABLE_LEVEL, min(LevelDomainResolver::MAX_PLAYABLE_LEVEL, $levelOverride))]
            : $this->levelDomain->resolve($creature->level);
        $dbColumnByKey = $this->mapCharacteristicKeysToDbColumns($entity);
        $ephemeralKeys = $this->ephemeralCharacteristicKeys();
        $ephemeralValues = array_intersect_key($ephemeralValues, array_fill_keys($ephemeralKeys, true));

        $levelsPayload = [];
        $lastUnresolved = [];

        foreach ($levels as $level) {
            $itemTotals = $this->itemBonusLimiter->apply(
                $this->mergedEquipmentTotals($creature->items, $level)
            );
            $objectByKey = $this->objectBonusMerger->mapToCharacteristicKeys($entity, $itemTotals);
            $traitByKey = $this->degreeBonusAggregator->aggregate(
                $this->traitsAtLevel($creature, $entity, $level),
                $level,
                $entity,
            );
            $conditionByKey = $this->degreeBonusAggregator->aggregate($creature->conditions, $level, $entity);
            $resolved = $this->resolveAtLevel(
                $creature,
                $entity,
                $level,
                $objectByKey,
                $dbColumnByKey,
                $ephemeralValues,
                $itemTotals,
                $traitByKey,
                $conditionByKey
            );
            $levelsPayload[] = [
                'level' => $level,
                'characteristics' => $resolved['characteristics'],
                'variables' => $resolved['variables'],
            ];
            $lastUnresolved = $resolved['unresolved_computed_keys'];
        }

        $first = $levelsPayload[0] ?? [
            'level' => 1,
            'characteristics' => [],
            'variables' => [],
        ];

        $computedBc = [];
        foreach ($first['characteristics'] as $key => $row) {
            $computedBc[$key] = [
                'key' => $key,
                'value' => $row['total'],
                'base' => $row['base'],
                'object' => $row['object'],
                'context' => $row['context'],
                'ephemeral' => $row['ephemeral'],
                'permanent' => $row['permanent'],
                'capped' => $row['capped'],
                'source' => $row['source'],
                'formula' => $row['formula'],
                'formula_display' => $row['formula_display'],
                'substituted' => $row['substituted'],
                'placeholders' => $row['placeholders'],
                'context_raw' => $row['context_raw'],
                'total_raw' => $row['total_raw'] ?? null,
            ];
        }

        return [
            'entity' => $entity,
            'default_level' => $first['level'],
            'levels' => $levelsPayload,
            'variables' => $first['variables'],
            'computed' => $computedBc,
            'unresolved_computed_keys' => $lastUnresolved,
            'items' => [
                'aggregated' => $this->itemBonusLimiter->apply(
                    $this->mergedEquipmentTotals($creature->items)
                ),
                'lines' => $this->itemBonusAggregator->aggregatePerItemLines($creature->items),
            ],
        ];
    }

    /**
     * Même calcul que {@see resolve()}, avec des colonnes brouillon (non persistées).
     *
     * Sert l’aperçu d’édition : totaux et bonus saisis remplacent les valeurs en base
     * le temps du calcul.
     *
     * @param  array<string, mixed>  $columnOverrides
     * @return array{
     *   entity: string,
     *   default_level: int,
     *   levels: list<array{level: int, characteristics: array<string, array<string, mixed>>, variables: array<string, float|int>}>,
     *   variables: array<string, float|int>,
     *   computed: array<string, array<string, mixed>>,
     *   unresolved_computed_keys: list<string>,
     *   items: array{aggregated: array<string, int>, lines: list<array{item_id: int, name: string, quantity: int, bonuses: array<string, int>}>}
     * }
     */
    public function resolvePreview(
        Creature $creature,
        string $entity,
        array $columnOverrides,
        ?int $levelOverride = null,
    ): array {
        $preview = $creature->replicate();
        $preview->id = $creature->getKey();
        $preview->exists = true;
        foreach (['items', 'monster', 'npc'] as $relation) {
            if ($creature->relationLoaded($relation)) {
                $preview->setRelation($relation, $creature->getRelation($relation));
            }
        }

        [$creatureOverrides, $profileMasteryOverrides] = $this->partitionPreviewOverrides($columnOverrides);

        foreach ($creatureOverrides as $column => $value) {
            $preview->setAttribute($column, $value);
        }

        $this->applyProfileMasteryPreviewOverrides($preview, $profileMasteryOverrides);

        return $this->resolve($preview, $entity, [], $levelOverride);
    }

    /**
     * @param  array<mixed, mixed>  $overrides
     * @return array{0: array<string, string|null>, 1: array<string, int>}
     */
    private function partitionPreviewOverrides(array $overrides): array
    {
        $creatureAllowed = array_fill_keys([
            ...CreatureComposableColumns::all(),
            ...CreatureComposableColumns::contextColumns(),
            'level',
            'life_dice_total',
        ], true);
        $profileAllowed = array_fill_keys(ProfileMasteryColumns::SKILL_COLUMNS, true);

        $creatureClean = [];
        $profileClean = [];
        foreach ($overrides as $column => $value) {
            if (! is_string($column)) {
                continue;
            }
            if (isset($profileAllowed[$column])) {
                if ($value === null || $value === '') {
                    $profileClean[$column] = 0;

                    continue;
                }
                if (! is_scalar($value) || ! is_numeric($value)) {
                    continue;
                }
                $profileClean[$column] = max(0, min(
                    ProfileMasteryColumns::maxFor($column),
                    (int) $value,
                ));

                continue;
            }
            if (! isset($creatureAllowed[$column])) {
                continue;
            }
            if ($value === null || $value === '') {
                $creatureClean[$column] = null;

                continue;
            }
            if (! is_scalar($value)) {
                continue;
            }
            $creatureClean[$column] = mb_substr(trim((string) $value), 0, 400);
        }

        return [$creatureClean, $profileClean];
    }

    /**
     * Applique les paliers de maîtrise brouillon sur la relation monstre (aperçu édition).
     *
     * @param  array<string, int>  $profileMasteryOverrides
     */
    private function applyProfileMasteryPreviewOverrides(Creature $preview, array $profileMasteryOverrides): void
    {
        if ($profileMasteryOverrides === []) {
            return;
        }

        $monster = $preview->relationLoaded('monster')
            ? $preview->getRelation('monster')
            : $preview->monster()->first();
        if (! $monster instanceof Monster) {
            return;
        }

        $draftMonster = $monster->replicate();
        $draftMonster->id = $monster->getKey();
        $draftMonster->exists = true;
        foreach ($profileMasteryOverrides as $column => $tier) {
            $draftMonster->setAttribute($column, $tier);
        }
        $preview->setRelation('monster', $draftMonster);
    }

    /**
     * @param  array<string, int>  $objectByKey
     * @param  array<string, string>  $dbColumnByKey
     * @param  array<string, int|float>  $ephemeralValues
     * @param  array<string, int>  $itemTotals  Clés courtes d'agrégation (strength, wakfu_recharge…)
     * @return array{
     *   characteristics: array<string, array<string, mixed>>,
     *   variables: array<string, float|int>,
     *   unresolved_computed_keys: list<string>
     * }
     */
    private function resolveAtLevel(
        Creature $creature,
        string $entity,
        int $level,
        array $objectByKey,
        array $dbColumnByKey,
        array $ephemeralValues = [],
        array $itemTotals = [],
        array $traitByKey = [],
        array $conditionByKey = []
    ): array {
        $variables = $this->variableMapBuilder->buildBaseMap($creature, $entity);
        $variables = $this->stripContextColumnsFromVariables($variables);
        $variables['level_creature'] = $level;
        $variables['level'] = $level;
        $lifeDiceTotal = $creature->getAttribute('life_dice_total');
        if ($lifeDiceTotal !== null && $lifeDiceTotal !== '') {
            $variables['life_dice_total_creature'] = (float) $lifeDiceTotal;
            $variables['life_dice_total'] = (float) $lifeDiceTotal;
        }
        $variables = FormulaVariableResolver::withShortNames('creature', $variables);

        // Les formules utilisent les clés groupe objet ([strength_object], [wakfu_recharge_object]),
        // pas les clés créature suffixées ([strength_creature_object]).
        foreach ($itemTotals as $shortKey => $amount) {
            $variables[$this->objectFormulaVariableKey((string) $shortKey)] = (float) $amount;
        }

        foreach ($this->profileMasteryResolver->resolveForCreature($creature, $level) as $profileKey => $tier) {
            $variables[$profileKey] = (float) $tier;
        }

        // Deux jeux : permanent (éphémères à 0, bornes absolues) et complet (buffs actifs inclus).
        $permanentVars = $variables;
        foreach ($ephemeralValues as $ephemeralKey => $value) {
            $variables[$ephemeralKey] = (float) $value;
            $permanentVars[$ephemeralKey] = 0.0;
        }
        $hasEphemeral = $ephemeralValues !== [];
        $careerScores = $entity === 'npc' ? $this->careerScores->scores($creature, $level) : [];

        $characteristics = [];
        $resolvedKeys = [];

        // 1) Totaux explicites (colonnes non nulles) — priorité d'affichage.
        // La colonne porte déjà le total : [base] reste à 0 pour ne pas compter deux fois l'intrinsèque.
        $variables['base'] = $permanentVars['base'] = 0.0;
        foreach ($dbColumnByKey as $key => $column) {
            if (! CreatureComposableColumns::isComposable($column)) {
                continue;
            }
            if (! $creature->hasExplicitTotal($column)) {
                continue;
            }
            $explicit = $this->evaluateLevelAware($creature->getAttribute($column), $permanentVars) ?? 0.0;
            $object = (float) ($objectByKey[$key] ?? 0);
            $contextRaw = $creature->contextBonusRaw($column);
            $context = $this->evaluateContext($contextRaw, $permanentVars);
            $basePermanent = $this->evaluateBaseFormula($key, $entity, $permanentVars) ?? 0.0;
            $ephemeral = $hasEphemeral
                ? ($this->evaluateBaseFormula($key, $entity, $variables) ?? 0.0) - $basePermanent
                : 0.0;
            [$permanent, $capped] = $this->applyAbsoluteLimit($key, $entity, $explicit, $permanentVars);
            $total = $permanent + $ephemeral;
            $this->storeResolvedCharacteristic(
                $characteristics,
                $variables,
                $permanentVars,
                $key,
                $entity,
                compact('basePermanent', 'object', 'context', 'ephemeral', 'permanent', 'capped', 'total'),
                'total_column',
                $contextRaw,
                is_numeric(trim((string) $creature->getAttribute($column))) ? null : (string) $creature->getAttribute($column)
            );
            $this->annotatePassiveLayers($characteristics, $key, $traitByKey, $conditionByKey);
            $resolvedKeys[$key] = true;
        }
        $variables = FormulaVariableResolver::withShortNames('creature', $variables);
        $permanentVars = FormulaVariableResolver::withShortNames('creature', $permanentVars);

        // 2) Caractéristiques calculées / composées (passes itératives).
        $computedKeys = $this->listComposableAndComputedKeys($entity, $dbColumnByKey);
        $computedKeySet = array_fill_keys($computedKeys, true);
        $maxPasses = max(32, count($computedKeys) + 5);
        for ($pass = 0; $pass < $maxPasses; $pass++) {
            $this->injectIntimidationAbilityModifier($creature, $variables);
            $this->injectIntimidationAbilityModifier($creature, $permanentVars);
            $variables = FormulaVariableResolver::withShortNames('creature', $variables);
            $permanentVars = FormulaVariableResolver::withShortNames('creature', $permanentVars);
            $progress = false;
            foreach ($computedKeys as $key) {
                if (isset($resolvedKeys[$key])) {
                    continue;
                }

                $def = $this->getter->getDefinition($key, $entity);
                $hasFormula = is_string($def['formula'] ?? null) && trim((string) $def['formula']) !== '';
                // Ne pas figer une formule tant que ses dépendances calculées (mods, bonus maîtrise…)
                // ne sont pas résolues — sinon les placeholders manquants valent 0 trop tôt.
                if (
                    $hasFormula
                    && $this->formulaHasUnresolvedComputedDependency(
                        (string) $def['formula'],
                        $computedKeySet,
                        $resolvedKeys
                    )
                ) {
                    continue;
                }

                $column = $dbColumnByKey[$key] ?? null;
                $object = (float) ($objectByKey[$key] ?? 0);
                $contextRaw = is_string($column) ? $creature->contextBonusRaw($column) : null;
                $context = $this->evaluateContext($contextRaw, $permanentVars);
                $intrinsic = $this->intrinsicBaseValue($creature, $column, $def, $careerScores);
                if ($this->bonusReplacesFixedDefault($key, $contextRaw)) {
                    // PA, PM, PO, invocations : le bonus remplace le défaut, il ne s’y ajoute pas.
                    $intrinsic = 0.0;
                }
                $variables['base'] = $permanentVars['base'] = $intrinsic;
                $base = $this->evaluateBaseFormula($key, $entity, $permanentVars);

                // Si pas de formule de base et pas de contexte/objet, ignorer (sauf si formule pure sans colonne).
                if ($base === null && ! $hasFormula && $object === 0.0 && ($contextRaw === null || $context === 0.0)) {
                    if ($column === null) {
                        continue;
                    }
                    // Colonne composable sans total ni contexte → default_value seed, sinon 0
                    $default = $def['default_value'] ?? null;
                    $base = ($default !== null && $default !== '' && is_numeric($default))
                        ? (float) $default
                        : 0.0;
                }
                if ($base === null && $hasFormula) {
                    // Formule non encore résolue (dépendances manquantes) → attendre une autre passe.
                    continue;
                }

                $baseValue = $base ?? 0.0;
                $ephemeral = ($hasEphemeral && $hasFormula)
                    ? ($this->evaluateBaseFormula($key, $entity, $variables) ?? $baseValue) - $baseValue
                    : 0.0;
                // Si la formule inclut déjà les clés *_object, ne pas recompter la couche objets.
                $objectAlreadyInFormula = $hasFormula && str_contains((string) $def['formula'], '_object]');
                $trait = (float) ($traitByKey[$key] ?? 0);
                $condition = (float) ($conditionByKey[$key] ?? 0);
                $rawPermanent = ($objectAlreadyInFormula
                    ? $baseValue + $context
                    : $baseValue + $object + $context) + $trait + $condition;
                [$permanent, $capped] = $this->applyAbsoluteLimit($key, $entity, $rawPermanent, $permanentVars);
                $total = $permanent + $ephemeral;
                $this->storeResolvedCharacteristic(
                    $characteristics,
                    $variables,
                    $permanentVars,
                    $key,
                    $entity,
                    [
                        'basePermanent' => $objectAlreadyInFormula ? ($baseValue - $object) : $baseValue,
                        'object' => $object,
                        'context' => $context,
                        'ephemeral' => $ephemeral,
                        'permanent' => $permanent,
                        'capped' => $capped,
                        'total' => $total,
                    ],
                    'composed',
                    $contextRaw
                );
                $this->annotatePassiveLayers($characteristics, $key, $traitByKey, $conditionByKey);
                $variables = FormulaVariableResolver::withShortNames('creature', $variables);
                $permanentVars = FormulaVariableResolver::withShortNames('creature', $permanentVars);
                $resolvedKeys[$key] = true;
                $progress = true;
            }
            if (! $progress) {
                break;
            }
        }

        // Bonus objet sans formule / hors liste composable : exposer quand même la couche object.
        foreach ($objectByKey as $key => $amount) {
            if (isset($resolvedKeys[$key]) || (float) $amount === 0.0) {
                continue;
            }
            $def = $this->getter->getDefinition($key, $entity);
            if ($def === null) {
                continue;
            }
            $column = $dbColumnByKey[$key] ?? null;
            $variables['base'] = $permanentVars['base'] = $this->intrinsicBaseValue($creature, $column, $def, $careerScores);
            $contextRaw = is_string($column) ? $creature->contextBonusRaw($column) : null;
            $context = $this->evaluateContext($contextRaw, $permanentVars);
            $base = $this->evaluateBaseFormula($key, $entity, $permanentVars) ?? 0.0;
            $object = (float) $amount;
            $formula = is_string($def['formula'] ?? null) ? (string) $def['formula'] : '';
            $objectAlreadyInFormula = $formula !== '' && str_contains($formula, '_object]');
            $trait = (float) ($traitByKey[$key] ?? 0);
            $condition = (float) ($conditionByKey[$key] ?? 0);
            $rawPermanent = ($objectAlreadyInFormula ? $base + $context : $base + $object + $context) + $trait + $condition;
            [$permanent, $capped] = $this->applyAbsoluteLimit($key, $entity, $rawPermanent, $permanentVars);
            $this->storeResolvedCharacteristic(
                $characteristics,
                $variables,
                $permanentVars,
                $key,
                $entity,
                [
                    'basePermanent' => $objectAlreadyInFormula ? ($base - $object) : $base,
                    'object' => $object,
                    'context' => $context,
                    'ephemeral' => 0.0,
                    'permanent' => $permanent,
                    'capped' => $capped,
                    'total' => $permanent,
                ],
                'composed',
                $contextRaw
            );
            $this->annotatePassiveLayers($characteristics, $key, $traitByKey, $conditionByKey);
            $resolvedKeys[$key] = true;
        }

        foreach (array_unique([...array_keys($traitByKey), ...array_keys($conditionByKey)]) as $key) {
            if (isset($resolvedKeys[$key])) {
                continue;
            }
            $def = $this->getter->getDefinition($key, $entity);
            if ($def === null) {
                continue;
            }
            $column = $dbColumnByKey[$key] ?? null;
            $variables['base'] = $permanentVars['base'] = $this->intrinsicBaseValue($creature, $column, $def, $careerScores);
            $contextRaw = is_string($column) ? $creature->contextBonusRaw($column) : null;
            $context = $this->evaluateContext($contextRaw, $permanentVars);
            $base = $this->evaluateBaseFormula($key, $entity, $permanentVars) ?? 0.0;
            $trait = (float) ($traitByKey[$key] ?? 0);
            $condition = (float) ($conditionByKey[$key] ?? 0);
            $rawPermanent = $base + $context + $trait + $condition;
            [$permanent, $capped] = $this->applyAbsoluteLimit($key, $entity, $rawPermanent, $permanentVars);
            $this->storeResolvedCharacteristic(
                $characteristics,
                $variables,
                $permanentVars,
                $key,
                $entity,
                [
                    'basePermanent' => $base,
                    'object' => 0.0,
                    'context' => $context,
                    'ephemeral' => 0.0,
                    'permanent' => $permanent,
                    'capped' => $capped,
                    'total' => $permanent,
                ],
                'composed',
                $contextRaw
            );
            $this->annotatePassiveLayers($characteristics, $key, $traitByKey, $conditionByKey);
            $resolvedKeys[$key] = true;
        }
        unset($variables['base'], $permanentVars['base']);
        $variables = FormulaVariableResolver::withShortNames('creature', $variables);

        $unresolved = [];
        foreach ($computedKeys as $key) {
            if (! isset($resolvedKeys[$key])) {
                $def = $this->getter->getDefinition($key, $entity);
                if ($def !== null && ! empty($def['formula'])) {
                    $unresolved[] = $key;
                }
            }
        }

        $this->applyRuntimeTotalCaps($characteristics, $variables, $entity);

        return [
            'characteristics' => $characteristics,
            'variables' => $this->normalizeNumericMap($variables),
            'unresolved_computed_keys' => $unresolved,
        ];
    }

    /**
     * Borne la partie permanente si la caractéristique porte une limite absolue.
     *
     * @param  array<string, float|int>  $permanentVars
     * @return array{0: float, 1: bool} [valeur bornée, plafonnée ?]
     */
    private function applyAbsoluteLimit(string $key, string $entity, float $value, array $permanentVars): array
    {
        $def = $this->getter->getDefinition($key, $entity);
        if ($def === null || empty($def['limit_absolute'])) {
            return [$value, false];
        }
        $limits = $this->getter->getLimits($key, $entity, $permanentVars);
        if ($limits === null) {
            return [$value, false];
        }
        $bounded = max((float) $limits['min'], min((float) $limits['max'], $value));

        return [$bounded, abs($bounded - $value) > 1e-9];
    }

    /**
     * Construit une ligne runtime puis propage le total et sa partie permanente.
     *
     * @param  array<string, array<string, mixed>>  $characteristics
     * @param  array<string, float|int>  $variables
     * @param  array<string, float|int>  $permanentVars
     * @param  array{
     *   basePermanent: float,
     *   object: float,
     *   context: float,
     *   ephemeral: float,
     *   permanent: float,
     *   capped: bool,
     *   total: float
     * }  $layers
     */
    private function storeResolvedCharacteristic(
        array &$characteristics,
        array &$variables,
        array &$permanentVars,
        string $key,
        string $entity,
        array $layers,
        string $source,
        ?string $contextRaw,
        ?string $totalRaw = null
    ): void {
        $characteristics[$key] = $this->buildCharacteristicRow(
            $key,
            $entity,
            $layers['basePermanent'],
            $layers['object'],
            $layers['context'],
            $layers['ephemeral'],
            $layers['permanent'],
            $layers['capped'],
            $layers['total'],
            $source,
            $contextRaw,
            $variables
        );
        $characteristics[$key]['total_raw'] = $totalRaw;
        $variables[$key] = $layers['total'];
        $permanentVars[$key] = $layers['permanent'];
    }

    /**
     * Expose les couches trait / état sans les ajouter une seconde fois au total.
     *
     * Un total forcé les affiche mais ne les additionne pas, comme l’équipement.
     *
     * @param  array<string, array<string, mixed>>  $characteristics
     * @param  array<string, float>  $traitByKey
     * @param  array<string, float>  $conditionByKey
     */
    private function annotatePassiveLayers(
        array &$characteristics,
        string $key,
        array $traitByKey,
        array $conditionByKey,
    ): void {
        if (! isset($characteristics[$key])) {
            return;
        }
        $characteristics[$key]['trait'] = (float) ($traitByKey[$key] ?? 0);
        $characteristics[$key]['condition'] = (float) ($conditionByKey[$key] ?? 0);
    }

    /**
     * Retire les termes éphémères additifs ou soustractifs (`±[clé_buff]`) d'une formule, hors combat.
     */
    private function stripEphemeralTerms(?string $formula): ?string
    {
        if ($formula === null || $formula === '') {
            return $formula;
        }
        $keys = $this->ephemeralCharacteristicKeys();
        if ($keys === []) {
            return $formula;
        }
        $alts = implode('|', array_map(static fn (string $k): string => preg_quote($k, '/'), $keys));
        $pattern = '/\\s*[+\\-]\\s*\\[(?:'.$alts.')\\]/';

        return (string) preg_replace($pattern, '', $formula);
    }

    /**
     * Clés de nature buff_debuff (termes éphémères des formules).
     *
     * @return list<string>
     */
    private function ephemeralCharacteristicKeys(): array
    {
        if ($this->ephemeralKeysMemo !== null) {
            return $this->ephemeralKeysMemo;
        }

        /** @var list<string> $keys */
        $keys = Characteristic::query()
            ->where('nature', CharacteristicNature::BuffDebuff->value)
            ->pluck('key')
            ->all();

        return $this->ephemeralKeysMemo = $keys;
    }

    /**
     * Plafonds métier après composition : bornes lues depuis min/max (Wakfu 1–9),
     * plus plafond dynamique des invocations par le bonus de maîtrise.
     *
     * @param  array<string, array<string, mixed>>  $characteristics
     * @param  array<string, float|int>  $variables
     */
    private function applyRuntimeTotalCaps(array &$characteristics, array &$variables, string $entity): void
    {
        if (isset($characteristics['wakfu_reserve_creature'])) {
            $limits = $this->getter->getLimits('wakfu_reserve_creature', $entity, $variables);
            if ($limits !== null) {
                $row = &$characteristics['wakfu_reserve_creature'];
                $total = max((float) $limits['min'], min((float) $limits['max'], (float) ($row['total'] ?? 0)));
                $row['total'] = $total;
                $variables['wakfu_reserve_creature'] = $total;
            }
        }

        if (isset($characteristics['summoning_creature'])) {
            $row = &$characteristics['summoning_creature'];
            $total = (float) ($row['total'] ?? 0);
            $limits = $this->getter->getLimits('summoning_creature', $entity, $variables);
            if ($limits !== null) {
                $total = max((float) $limits['min'], min((float) $limits['max'], $total));
            }
            // Plafond dynamique métier : ne jamais dépasser le bonus de maîtrise actif.
            $mastery = (float) ($variables['mastery_bonus_creature'] ?? 0);
            if ($mastery > 0) {
                $total = min($total, $mastery);
            }
            $row['total'] = $total;
            $variables['summoning_creature'] = $total;
        }
    }

    /**
     * @param  array<string, float|int>  $variables
     * @return array<string, mixed>
     */
    private function buildCharacteristicRow(
        string $key,
        string $entity,
        float $base,
        float $object,
        float $context,
        float $ephemeral,
        float $permanent,
        bool $capped,
        float $total,
        string $source,
        ?string $contextRaw,
        array $variables
    ): array {
        $def = $this->getter->getDefinition($key, $entity);
        $formula = is_string($def['formula'] ?? null) ? $def['formula'] : null;
        $shownFormula = $ephemeral === 0.0 ? $this->stripEphemeralTerms($formula) : $formula;
        $ids = $this->formulas->extractVariablePlaceholders($shownFormula);
        $placeholders = [];
        foreach ($ids as $id) {
            $placeholders[] = [
                'id' => $id,
                'value' => isset($variables[$id]) ? (float) $variables[$id] : 0.0,
            ];
        }

        $formulaDisplay = isset($def['formula_display']) && is_string($def['formula_display'])
            ? $def['formula_display']
            : null;
        if (in_array($key, self::FIXED_COMBAT_STAT_KEYS, true)) {
            if ($source === 'total_column') {
                $formulaDisplay = 'valeur forcée';
            } elseif ($contextRaw !== null && trim($contextRaw) !== '' && ! $this->isNumericZero($contextRaw)) {
                $formulaDisplay = 'bonus + équip.';
            } else {
                $formulaDisplay = 'défaut + équip.';
            }
        }

        return [
            'key' => $key,
            'base' => $base,
            'object' => $object,
            'context' => $context,
            'ephemeral' => $ephemeral,
            'permanent' => $permanent,
            'capped' => $capped,
            'total' => $total,
            'source' => $source,
            'context_raw' => $contextRaw,
            'formula' => $formula,
            'formula_display' => $formulaDisplay,
            'substituted' => $this->formulas->substitutePlaceholdersForDisplay($shownFormula, $variables),
            'placeholders' => $placeholders,
        ];
    }

    /**
     * Un bonus saisi sur PA, PM, PO ou les invocations remplace le défaut.
     *
     * @example $this->bonusReplacesFixedDefault('action_points_creature', '4') // true
     */
    private function bonusReplacesFixedDefault(string $key, ?string $contextRaw): bool
    {
        if (! in_array($key, self::FIXED_COMBAT_STAT_KEYS, true)) {
            return false;
        }
        if ($contextRaw === null || trim($contextRaw) === '' || $this->isNumericZero($contextRaw)) {
            return false;
        }

        return true;
    }

    private function isNumericZero(string $raw): bool
    {
        $text = trim($raw);

        return is_numeric($text) && (float) $text == 0.0;
    }

    /**
     * @param  array<string, true>  $computedKeySet
     * @param  array<string, true>  $resolvedKeys
     */
    private function formulaHasUnresolvedComputedDependency(
        string $formula,
        array $computedKeySet,
        array $resolvedKeys
    ): bool {
        foreach ($this->formulas->extractVariablePlaceholders($formula) as $id) {
            if ($id === '' || ! isset($computedKeySet[$id])) {
                continue;
            }
            if (! isset($resolvedKeys[$id])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, float|int>  $variables
     */
    private function evaluateBaseFormula(string $key, string $entity, array $variables): ?float
    {
        if ($key === 'life_points_creature') {
            $special = $this->evaluateLifePointsFormula($variables);
            if ($special !== null) {
                return $special;
            }
        }

        $def = $this->getter->getDefinition($key, $entity);
        if ($def === null) {
            return null;
        }
        $formula = $def['formula'] ?? null;
        if (! is_string($formula) || trim($formula) === '') {
            return null;
        }

        return $this->formulas->evaluate($formula, $variables, SafeExpressionEvaluator::DICE_MODE_MIN);
    }

    /**
     * Part des dés (calculateur) + max(0, mod. Vit) × niveau + équipement.
     * Si aucune part n’est enregistrée, laisse la formule seed (½ dé) s’appliquer.
     *
     * @param  array<string, float|int>  $variables
     */
    private function evaluateLifePointsFormula(array $variables): ?float
    {
        if (! array_key_exists('life_dice_total_creature', $variables)
            && ! array_key_exists('life_dice_total', $variables)
        ) {
            // Ancienne formule seed, avec mod. Vitalité jamais négatif.
            $hit = (float) ($variables['hit_dice_creature'] ?? $variables['hit_dice'] ?? 0);
            $mod = max(0.0, (float) ($variables['modifier_vitality_creature'] ?? $variables['modifier_vitality'] ?? 0));
            $level = max(1.0, (float) ($variables['level_creature'] ?? $variables['level'] ?? 1));
            $equip = (float) ($variables['life_points_max_object'] ?? 0);

            return $hit + ($mod * $level) + (($level - 1.0) * round($hit / 2.0)) + $equip;
        }

        $diceTotal = (float) ($variables['life_dice_total_creature'] ?? $variables['life_dice_total'] ?? 0);
        $mod = max(0.0, (float) ($variables['modifier_vitality_creature'] ?? $variables['modifier_vitality'] ?? 0));
        $level = max(1.0, (float) ($variables['level_creature'] ?? $variables['level'] ?? 1));
        $equip = (float) ($variables['life_points_max_object'] ?? 0);

        return $diceTotal + ($mod * $level) + $equip;
    }

    /**
     * Colonne de stockage : la surcharge d’entité si elle en pose une.
     *
     * Les invocations monstre n’ont pas de colonne propre : on garde `invocation`.
     * Les autres surcharges sans colonne (CA, dégâts…) restent calculées par formule.
     */
    private function inheritedDbColumn(?CharacteristicCreature $base, ?CharacteristicCreature $overlay): ?string
    {
        $overlayCol = $overlay?->db_column;
        if (is_string($overlayCol) && $overlayCol !== '') {
            return $overlayCol;
        }
        $key = $overlay?->characteristic?->key ?? $base?->characteristic?->key;
        if ($overlay !== null && $key !== 'summoning_creature') {
            return null;
        }
        $baseCol = $base?->db_column;

        return (is_string($baseCol) && $baseCol !== '') ? $baseCol : null;
    }

    /**
     * Valeur intrinsèque exposée à `[base]` : colonne numérique, score de carrière PNJ, sinon `default_value`, sinon 0.
     *
     * @param  array<string, mixed>|null  $def
     * @param  array<string, int>  $careerScores
     *
     * @example $this->intrinsicBaseValue($creature, 'pa', ['default_value' => '6']) // 6.0 si pa est vide
     */
    private function intrinsicBaseValue(Creature $creature, ?string $column, ?array $def, array $careerScores = []): float
    {
        if (is_string($column) && $column !== '') {
            $raw = $creature->getAttribute($column);
            if (is_numeric($raw)) {
                return (float) $raw;
            }
            if (isset($careerScores[$column])) {
                return (float) $careerScores[$column];
            }
        }
        $default = $def['default_value'] ?? null;

        return is_numeric($default) ? (float) $default : 0.0;
    }

    /**
     * @param  array<string, float|int>  $variables
     */
    private function evaluateContext(?string $raw, array $variables): float
    {
        return $this->evaluateLevelAware($raw, $variables) ?? 0.0;
    }

    /**
     * Évalue une saisie créature dépendant du niveau : nombre, formule `{…}` ou table par niveau
     * (`{1:3,6:4}` / JSON). Arrondi à l'inférieur par défaut (`{…}` vaut `{…}-`) ; seul `}+` arrondit au supérieur.
     *
     * @param  array<string, float|int>  $variables
     */
    private function evaluateLevelAware(mixed $raw, array $variables): ?float
    {
        if ($raw === null || trim((string) $raw) === '') {
            return null;
        }
        $raw = trim((string) $raw);
        if (is_numeric($raw)) {
            return (float) $raw;
        }
        if (str_starts_with($raw, '{') && str_ends_with($raw, '}') && ! FormulaConfigDecoder::isTable($raw)) {
            $raw .= '-';
        }

        $value = FormulaConfigDecoder::isTable($raw)
            ? $this->formulas->evaluate($raw, $variables, SafeExpressionEvaluator::DICE_MODE_MIN)
            : $this->expressionParser->evaluate($raw, $variables, SafeExpressionEvaluator::DICE_MODE_MIN);

        return $value === null ? null : (float) floor($value + 1e-9);
    }

    /**
     * @return array<string, string> characteristic_key => db_column
     */
    private function mapCharacteristicKeysToDbColumns(string $entity): array
    {
        $map = [];
        $rows = CharacteristicCreature::query()
            ->whereIn('entity', [CharacteristicCreature::ENTITY_ALL, $entity])
            ->whereNotNull('db_column')
            ->with('characteristic')
            ->get()
            ->groupBy('characteristic_id');

        foreach ($rows as $group) {
            $base = $group->firstWhere('entity', CharacteristicCreature::ENTITY_ALL);
            $overlay = $group->firstWhere('entity', $entity);
            $row = $overlay ?? $base;
            if ($row === null || $row->characteristic === null) {
                continue;
            }
            $col = $this->inheritedDbColumn($base, $overlay);
            if ($col === null) {
                continue;
            }
            $map[$row->characteristic->key] = $col;
        }

        return $map;
    }

    /**
     * @param  array<string, string>  $dbColumnByKey
     * @return list<string>
     */
    private function listComposableAndComputedKeys(string $entity, array $dbColumnByKey): array
    {
        $keys = [];

        foreach ($dbColumnByKey as $key => $column) {
            if (CreatureComposableColumns::isComposable($column)) {
                $keys[$key] = true;
            }
        }

        $ids = CharacteristicCreature::query()
            ->whereIn('entity', [CharacteristicCreature::ENTITY_ALL, $entity])
            ->whereNotNull('formula')
            ->distinct()
            ->pluck('characteristic_id');

        foreach (Characteristic::query()->whereIn('id', $ids)->orderBy('id')->pluck('key') as $key) {
            if (! is_string($key) || $key === '') {
                continue;
            }
            $def = $this->getter->getDefinition($key, $entity);
            $formula = $def['formula'] ?? null;
            if ($def === null || ! is_string($formula) || trim($formula) === '') {
                continue;
            }
            $keys[$key] = true;
        }

        return array_keys($keys);
    }

    /**
     * @param  array<string, float|int>  $variables
     * @return array<string, float|int>
     */
    private function stripContextColumnsFromVariables(array $variables): array
    {
        foreach (CreatureComposableColumns::contextColumns() as $contextCol) {
            unset($variables[$contextCol]);
        }

        return $variables;
    }

    /**
     * @param  array<string, int|float>  $map
     * @return array<string, float|int>
     */
    private function normalizeNumericMap(array $map): array
    {
        $out = [];
        foreach ($map as $k => $v) {
            $out[$k] = is_float($v) && floor($v) === $v ? (int) $v : (float) $v;
        }

        return $out;
    }

    /**
     * Clé de formule objet à partir d'une clé courte d'agrégation (`strength` → `strength_object`).
     */
    private function objectFormulaVariableKey(string $shortKey): string
    {
        return KrosmozEquipmentBonusKey::canonicalShort($shortKey).'_object';
    }

    /**
     * Modificateur Force ou Chance pour Intimidation (choix fiche créature).
     *
     * @param  array<string, float|int>  $variables
     */
    private function injectIntimidationAbilityModifier(Creature $creature, array &$variables): void
    {
        $ability = (string) ($creature->intimidation_ability ?? 'strength');
        $modKey = $ability === 'chance'
            ? 'modifier_chance_creature'
            : 'modifier_strength_creature';

        if (! array_key_exists($modKey, $variables)) {
            return;
        }

        $value = (float) $variables[$modKey];
        $variables['intimidation_ability_modifier_creature'] = $value;
        $variables['intimidation_ability_modifier'] = $value;
    }

    /**
     * Bonus des pièces équipées + paliers de panoplie atteints.
     *
     * @param  Collection<int, Item>|\Illuminate\Database\Eloquent\Collection<int, Item>  $items
     * @return array<string, int>
     */
    private function mergedEquipmentTotals($items, ?int $creatureLevel = null): array
    {
        $totals = $this->itemBonusAggregator->aggregateTotals($items, $creatureLevel);
        foreach ($this->panoplyBonusAggregator->aggregateTotals($items) as $key => $value) {
            $totals[$key] = ($totals[$key] ?? 0) + (int) $value;
        }

        return $totals;
    }

    /**
     * Traits dont les degrés comptent au niveau lu : carrière du palier, plus les ajouts manuels.
     *
     * @return iterable<int, CreatureTrait>
     */
    private function traitsAtLevel(Creature $creature, string $entity, int $level): iterable
    {
        if ($entity !== 'npc') {
            return $creature->creatureTraits;
        }

        $presented = $this->npcCareerPresented($creature);
        if ($presented === null) {
            return $creature->creatureTraits;
        }

        $activeIds = [];
        foreach ($this->careerResolver->active($presented, $level)['traits'] ?? [] as $row) {
            if (is_array($row) && isset($row['id'])) {
                $activeIds[(int) $row['id']] = true;
            }
        }
        $careerIds = [];
        foreach ($presented['traits'] ?? [] as $row) {
            if (is_array($row) && isset($row['id'])) {
                $careerIds[(int) $row['id']] = true;
            }
        }

        $manual = $creature->creatureTraits->filter(
            static fn (CreatureTrait $trait): bool => ! isset($careerIds[(int) $trait->id]),
        );
        if ($activeIds === []) {
            return $manual;
        }

        $careerTraits = CreatureTrait::query()
            ->visibleToUser(auth()->user())
            ->with(['degrees.effects.subEffect'])
            ->whereIn('id', array_keys($activeIds))
            ->get();

        return $manual->concat($careerTraits);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function npcCareerPresented(Creature $creature): ?array
    {
        $npc = $creature->relationLoaded('npc') ? $creature->npc : $creature->npc()->first();
        if (! $npc instanceof Npc || ! is_array($npc->career)) {
            return null;
        }
        if ($this->npcCareerPresentedId === (int) $npc->id && is_array($this->npcCareerPresentedMemo)) {
            return $this->npcCareerPresentedMemo;
        }

        $this->npcCareerPresentedId = (int) $npc->id;
        $this->npcCareerPresentedMemo = $this->careerResolver->present(
            NpcCareer::fromArray($npc->career),
            $this->careerApplier->context($npc),
        );

        return $this->npcCareerPresentedMemo;
    }
}
