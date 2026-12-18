<?php

declare(strict_types=1);

namespace Tests\Unit\Npc;

use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerContext;
use App\Support\Npc\Career\NpcCareerResolver;
use PHPUnit\Framework\TestCase;

/**
 * Calcul de la fiche sans base : points, forçage, retraits, activation par niveau.
 */
class NpcCareerResolverTest extends TestCase
{
    public function test_points_then_bonus_then_force(): void
    {
        $career = NpcCareer::fromArray([
            'levels' => [
                '1' => [
                    'scores' => [
                        'strong' => 14, 'intel' => 8, 'agi' => 10,
                        'chance' => 8, 'sagesse' => 8, 'vitality' => 12,
                    ],
                ],
                '4' => [
                    'ability' => ['mode' => 'points', 'grants' => ['strong' => 2]],
                    'stats' => ['strong' => ['mode' => 'bonus', 'value' => 1]],
                ],
                '10' => [
                    'stats' => ['strong' => ['mode' => 'forced', 'value' => 18]],
                ],
            ],
        ]);

        $presented = (new NpcCareerResolver)->present($career, new NpcCareerContext(null, [], null, null));

        $this->assertSame(14, $presented['scores_by_level'][1]['strong']['value']);
        $this->assertFalse($presented['scores_by_level'][1]['strong']['forced']);
        $this->assertSame(17, $presented['scores_by_level'][4]['strong']['value']);
        $this->assertSame(18, $presented['scores_by_level'][10]['strong']['value']);
        $this->assertTrue($presented['scores_by_level'][10]['strong']['forced']);
        $this->assertTrue($presented['adjusted']);
    }

    public function test_removal_hides_passive_from_its_level(): void
    {
        $career = NpcCareer::fromArray([
            'levels' => [
                '6' => [
                    'removals' => [['type' => 'passive']],
                ],
            ],
        ]);
        $presented = (new NpcCareerResolver)->present($career, new NpcCareerContext(
            ['id' => 9, 'name' => 'Passif'],
            [],
            null,
            null,
        ));
        $active = (new NpcCareerResolver)->active($presented, 5);
        $this->assertSame([9], array_column($active['capabilities'], 'id'));

        $later = (new NpcCareerResolver)->active($presented, 6);
        $this->assertSame([], array_column($later['capabilities'], 'id'));
    }

    public function test_class_spell_waits_for_its_level(): void
    {
        $career = NpcCareer::fromArray([
            'levels' => [
                '8' => [
                    'spells' => [['slot' => 1, 'spell_id' => 40]],
                ],
            ],
        ]);
        $presented = (new NpcCareerResolver)->present($career, new NpcCareerContext(null, [], null, null));
        $early = (new NpcCareerResolver)->active($presented, 7);
        $this->assertSame([], $early['class_spells']);
        $on = (new NpcCareerResolver)->active($presented, 8);
        $this->assertSame(40, $on['class_spells'][0]['spell_id']);
    }

    public function test_style_prune_drops_other_style_capabilities(): void
    {
        $career = NpcCareer::fromArray([
            'levels' => [
                '3' => ['style' => 'ombre'],
                '6' => ['capabilities' => [2, 3]],
            ],
        ]);
        $pruned = $career->pruneStyle([
            'levels' => [
                6 => [
                    'capabilities' => [
                        ['id' => 2, 'style' => 'ombre', 'imposed' => false],
                        ['id' => 3, 'style' => 'tire-laine', 'imposed' => false],
                    ],
                ],
            ],
        ]);

        $this->assertSame([2], $pruned->level(6)['capabilities']);
    }
}
