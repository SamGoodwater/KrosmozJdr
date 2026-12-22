<?php

declare(strict_types=1);

namespace Tests\Unit\Services\PlayLog;

use App\Models\PlayLogMessage;
use App\Services\Jdr\DiceFormulaService;
use App\Services\Jdr\DiceNotationService;
use App\Services\PlayLog\PlayLogRoller;
use PHPUnit\Framework\TestCase;

/**
 * @see PlayLogRoller
 */
class PlayLogRollerTest extends TestCase
{
    private PlayLogRoller $roller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->roller = new PlayLogRoller(new DiceFormulaService(new DiceNotationService));
    }

    public function test_advantage_keeps_the_better_total(): void
    {
        $sequence = [4, 17];
        $result = $this->roller->roll('1d20', PlayLogMessage::MODE_ADVANTAGE, [
            'random_int' => function () use (&$sequence): int {
                return array_shift($sequence) ?? 1;
            },
        ]);

        $this->assertSame(17, (int) $result['total']);
        $this->assertCount(2, $result['rolls']);
        $this->assertSame(1, $result['kept_index']);
        $this->assertSame(17, $result['natural']);
    }

    public function test_disadvantage_keeps_the_worse_total(): void
    {
        $sequence = [4, 17];
        $result = $this->roller->roll('1d20', PlayLogMessage::MODE_DISADVANTAGE, [
            'random_int' => function () use (&$sequence): int {
                return array_shift($sequence) ?? 1;
            },
        ]);

        $this->assertSame(4, (int) $result['total']);
        $this->assertSame(0, $result['kept_index']);
    }

    public function test_d20_formula_signs_the_bonus(): void
    {
        $this->assertSame('1d20', $this->roller->d20Formula(0));
        $this->assertSame('1d20+5', $this->roller->d20Formula(5));
        $this->assertSame('1d20-2', $this->roller->d20Formula(-2));
    }
}
