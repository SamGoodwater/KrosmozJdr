<?php

declare(strict_types=1);

namespace App\Services\Characteristic\Formula;

/**
 * Valide une formule / valeur contextuelle saisie sur une créature.
 *
 * Règles :
 * - nombre simple, formule `{...}` avec suffixe d'arrondi, ou table par niveau `{1:3,6:4}`
 * - domaines `[x-y]` / `[ndX]` interdits (réservés au niveau)
 * - identifiants connus uniquement
 * - détection de cycle simple si la clé courante se référence elle-même
 *
 * @example
 *   $v->validate('{[niveau] / 3}+', 'armor_class_creature');
 */
final class ContextFormulaValidator
{
    public function __construct(
        private readonly FormulaExpressionParser $parser,
        private readonly CreatureFormulaPlaceholderValidator $placeholders,
        private readonly FormulaResolutionService $resolution
    ) {}

    /**
     * @return list<string>
     */
    public function validate(?string $raw, ?string $selfKey = null): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        if (FormulaConfigDecoder::isTable($raw)) {
            return $this->validateLevelTable($raw);
        }

        $allowed = array_keys($this->placeholders->buildAllowedPlaceholderSet());
        $errors = $this->parser->validate($raw, false, $allowed);

        if ($selfKey !== null && $selfKey !== '') {
            $canonical = $this->parser->canonicalIdentifiers($raw);
            $selfShort = preg_replace('/_(creature|object|spell)$/', '', $selfKey) ?: $selfKey;
            foreach ($canonical as $id) {
                if ($id === $selfKey || $id === $selfShort) {
                    $errors[] = sprintf('Référence circulaire interdite : [%s].', $id);
                }
            }
        }

        return array_values(array_unique($errors));
    }

    /**
     * Table par niveau (`{1:3,6:4}`) : seuils entre 1 et 30, valeurs numériques ou formules simples.
     *
     * @return list<string>
     */
    private function validateLevelTable(string $raw): array
    {
        $decoded = FormulaConfigDecoder::decode($raw);
        if ($decoded['type'] !== 'table') {
            return [];
        }
        if (! in_array($decoded['characteristic'], ['level', 'level_creature'], true)) {
            return ['Une table doit dépendre du niveau (characteristic : level).'];
        }

        $errors = $this->resolution->validateFormula($raw);
        foreach ($decoded['entries'] as $entry) {
            if ($entry['from'] < 1 || $entry['from'] > 30) {
                $errors[] = sprintf('Seuil de niveau %d hors limites (1 à 30).', $entry['from']);
            }
        }

        return array_values(array_unique($errors));
    }
}
