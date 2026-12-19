<?php

declare(strict_types=1);

namespace Tests\Unit\Npc;

use App\Support\Npc\Career\NpcCareer;
use PHPUnit\Framework\TestCase;

/**
 * Décisions présentes dans une carrière (scores vs sac).
 */
class NpcCareerTest extends TestCase
{
    public function test_empty_career_does_not_define_ability_scores(): void // pragma: allowlist secret
    {
        $career = NpcCareer::fromArray(['levels' => []]);

        $this->assertFalse($career->definesAbilityScores()); // pragma: allowlist secret
    }

    public function test_language_addition_does_not_define_ability_scores(): void // pragma: allowlist secret
    {
        $career = NpcCareer::fromArray([
            'levels' => [
                '1' => [
                    'additions' => [['type' => 'language', 'id' => 4]],
                ],
            ],
        ]);

        $this->assertFalse($career->definesAbilityScores()); // pragma: allowlist secret
    }

    public function test_forced_stat_defines_ability_scores(): void // pragma: allowlist secret
    {
        $career = NpcCareer::fromArray([
            'levels' => [
                '1' => [
                    'stats' => ['strong' => ['mode' => 'forced', 'value' => 14]],
                ],
            ],
        ]);

        $this->assertTrue($career->definesAbilityScores()); // pragma: allowlist secret
    }

    public function test_point_buy_defines_ability_scores(): void // pragma: allowlist secret
    {
        $career = NpcCareer::fromArray([
            'levels' => [
                '1' => [
                    'scores' => [
                        'strong' => 14, 'intel' => 12, 'agi' => 8,
                        'chance' => 8, 'sagesse' => 8, 'vitality' => 8,
                    ],
                ],
            ],
        ]);

        $this->assertTrue($career->definesAbilityScores()); // pragma: allowlist secret
    }
}
