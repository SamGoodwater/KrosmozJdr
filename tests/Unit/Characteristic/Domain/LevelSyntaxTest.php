<?php

declare(strict_types=1);

namespace Tests\Unit\Characteristic\Domain;

use App\Services\Characteristic\Domain\LevelDomainResolver;
use App\Services\Characteristic\Domain\LevelSyntax;
use App\Services\Characteristic\Formula\FormulaExpressionParser;
use App\Services\Characteristic\Formula\SafeExpressionEvaluator;
use PHPUnit\Framework\TestCase;

/**
 * Liste `;`, fourchette `|` et dé dont les deux côtés peuvent être des formules.
 */
class LevelSyntaxTest extends TestCase
{
    private LevelSyntax $syntax;

    private FormulaExpressionParser $parser;

    private LevelDomainResolver $resolver;

    protected function setUp(): void
    {
        $this->syntax = new LevelSyntax;
        $this->parser = new FormulaExpressionParser(new SafeExpressionEvaluator);
        $this->resolver = new LevelDomainResolver($this->parser);
    }

    public function test_it_accepts_lists_pipes_and_dice_with_formulas_on_both_sides(): void
    {
        foreach ([
            '2;4;5;7',
            '3|5',
            '{[force]}|{[ini]}',
            '1|{[ini]}',
            '2d6',
            '{[niveau] - 1}d10',
            '{[niveau] - 1}d{[force] + 2}',
            '{8}d{4}',
            '1-5',
            '{8+[1d4]}',
            '{[5-8]}',
        ] as $value) {
            $this->assertSame([], $this->syntax->validate($value, $this->parser, null), $value);
        }
    }

    public function test_it_rejects_a_hyphen_between_formulas_a_mix_and_a_reversed_range(): void
    {
        $this->assertSame(
            [LevelSyntax::ERROR_HYPHEN],
            $this->syntax->validate('{[force]}-{[ini]}', $this->parser, null),
        );
        $this->assertSame(
            [LevelSyntax::ERROR_MIXED],
            $this->syntax->validate('1d6|3', $this->parser, null),
        );
        $this->assertSame(
            [LevelSyntax::ERROR_ORDER],
            $this->syntax->validate('5|1', $this->parser, null),
        );
        $this->assertSame(
            [LevelSyntax::ERROR_ORDER],
            $this->syntax->validate('{12}|{8}', $this->parser, null),
        );
    }

    public function test_it_expands_pipes_and_dice_without_turning_a_hyphen_into_subtraction(): void
    {
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], $this->syntax->expand('1|7', $this->parser));
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], $this->syntax->expand('1-7', $this->parser));
        $this->assertSame([8, 9, 10, 11, 12], $this->syntax->expand('{8}|{12}', $this->parser));
        $this->assertSame([2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12], $this->syntax->expand('2d{6}', $this->parser));
        $this->assertSame([2, 4, 5, 7], $this->resolver->resolve('2;4;5;7'));
        $this->assertSame([3, 4, 5], $this->resolver->resolve('3|5'));
        $this->assertSame([5, 6, 7, 8], $this->resolver->resolve('{[5-8]}'));
        $this->assertSame([1, 2, 3, 4], $this->resolver->resolve('1d4'));
        $this->assertNull($this->syntax->expand('{[niveau] - 1}d10', $this->parser));
        $this->assertNull($this->syntax->expand('{[force]}-{[ini]}', $this->parser));
    }
}
