<?php

declare(strict_types=1);

namespace App\Services\PlayLog;

use App\Models\PlayLogMessage;
use App\Services\Jdr\DiceFormulaService;
use App\Services\Jdr\DiceRollResult;
use InvalidArgumentException;

/**
 * Lance une formule une ou deux fois selon le mode, et garde le total extrême.
 *
 * @example (new PlayLogRoller($dice))->roll('1d20+5', PlayLogMessage::MODE_ADVANTAGE)
 */
final class PlayLogRoller
{
    public function __construct(
        private readonly DiceFormulaService $dice,
    ) {}

    /**
     * @param  array{
     *     reroll_ones?: bool,
     *     fixed_by_sides?: array<int, int>,
     *     random_int?: callable(int, int): int
     * }  $options
     * @return array{
     *     formula: string,
     *     mode: string,
     *     total: int|float,
     *     dice: list<string>,
     *     rolls: list<array{total: int|float, dice: list<string>}>,
     *     kept_index: int,
     *     natural: int|null,
     *     error: string|null
     * }
     *
     * @example $this->roll('1d20+3', 'advantage')
     */
    public function roll(string $formula, string $mode = PlayLogMessage::MODE_NORMAL, array $options = []): array
    {
        $mode = $this->normalizeMode($mode);
        $first = $this->dice->roll($formula, $options);
        if (! $first->isValid) {
            throw new InvalidArgumentException($first->error ?: 'Formule invalide');
        }

        $rolls = [$this->serializeRoll($first)];
        $keptIndex = 0;

        if ($mode !== PlayLogMessage::MODE_NORMAL) {
            $second = $this->dice->roll($formula, $options);
            if (! $second->isValid) {
                throw new InvalidArgumentException($second->error ?: 'Formule invalide');
            }
            $rolls[] = $this->serializeRoll($second);
            $keptIndex = $this->pickIndex($rolls[0]['total'], $rolls[1]['total'], $mode);
        }

        $kept = $rolls[$keptIndex];

        return [
            'formula' => $formula,
            'mode' => $mode,
            'total' => $kept['total'],
            'dice' => $kept['dice'],
            'rolls' => $rolls,
            'kept_index' => $keptIndex,
            'natural' => $this->naturalD20($kept['dice']),
            'error' => null,
        ];
    }

    public function normalizeMode(?string $mode): string
    {
        $value = is_string($mode) ? strtolower(trim($mode)) : '';

        return in_array($value, PlayLogMessage::MODES, true)
            ? $value
            : PlayLogMessage::MODE_NORMAL;
    }

    /**
     * Formule `1d20` avec un bonus signé.
     *
     * @example $this->d20Formula(5) // '1d20+5'
     */
    public function d20Formula(int $bonus): string
    {
        if ($bonus === 0) {
            return '1d20';
        }

        return $bonus > 0 ? '1d20+'.$bonus : '1d20'.$bonus;
    }

    /**
     * @return array{total: int|float, dice: list<string>}
     */
    private function serializeRoll(DiceRollResult $result): array
    {
        return [
            'total' => $result->result,
            'dice' => $result->breakdown,
        ];
    }

    private function pickIndex(int|float $left, int|float $right, string $mode): int
    {
        if ($mode === PlayLogMessage::MODE_ADVANTAGE) {
            return $right > $left ? 1 : 0;
        }

        return $right < $left ? 1 : 0;
    }

    /**
     * Premier d20 du détail, s’il y en a un.
     *
     * @param  list<string>  $dice
     */
    public function naturalD20(array $dice): ?int
    {
        foreach ($dice as $label) {
            if (! is_string($label)) {
                continue;
            }
            if (preg_match('/(?:^|[^0-9])1d20:\s*(\d+)=/i', $label, $match) === 1) {
                return (int) $match[1];
            }
            if (preg_match('/(?:^|[^0-9])d20:\s*(\d+)=/i', $label, $match) === 1) {
                return (int) $match[1];
            }
        }

        return null;
    }
}
