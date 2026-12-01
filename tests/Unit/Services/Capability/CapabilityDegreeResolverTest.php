<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Capability;

use App\Models\CapabilityDegree;
use App\Models\Entity\Capability;
use App\Models\Entity\Condition;
use App\Services\Capability\CapabilityDegreeResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CapabilityDegreeResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolve_all_includes_base_and_chain_inheritance(): void
    {
        $capability = Capability::factory()->create([
            'level' => '1',
            'pa' => '2',
            'po' => '4',
            'effect' => 'Base effect',
            'powerful' => null,
        ]);

        CapabilityDegree::query()->create([
            'capability_id' => $capability->id,
            'position' => 1,
            'required_level' => 5,
            'pa' => '3',
            'po' => null,
            'effect' => null,
            'note' => 'Niv 5',
            'inherits_conditions' => true,
        ]);

        CapabilityDegree::query()->create([
            'capability_id' => $capability->id,
            'position' => 2,
            'required_level' => 11,
            'pa' => null,
            'po' => '6',
            'effect' => 'Effet niveau 11',
            'note' => 'Niv 11',
            'inherits_conditions' => true,
        ]);

        $capability->refresh()->load(['degrees.conditions', 'conditions']);
        $resolved = app(CapabilityDegreeResolver::class)->resolveAll($capability);

        $this->assertCount(3, $resolved);
        $this->assertTrue($resolved[0]['is_base']);
        $this->assertSame('2', $resolved[0]['properties']['pa']);
        $this->assertSame('Base effect', $resolved[0]['effect']);

        $this->assertSame('3', $resolved[1]['properties']['pa']);
        $this->assertSame('degree', $resolved[1]['property_sources']['pa']);
        $this->assertSame('4', $resolved[1]['properties']['po']);
        $this->assertSame('base', $resolved[1]['property_sources']['po']);
        $this->assertSame('Base effect', $resolved[1]['effect']);
        $this->assertSame('base', $resolved[1]['effect_source']);

        $this->assertSame('3', $resolved[2]['properties']['pa']);
        $this->assertSame('previous', $resolved[2]['property_sources']['pa']);
        $this->assertSame('6', $resolved[2]['properties']['po']);
        $this->assertSame('degree', $resolved[2]['property_sources']['po']);
        $this->assertSame('Effet niveau 11', $resolved[2]['effect']);
        $this->assertSame('degree', $resolved[2]['effect_source']);
    }

    public function test_conditions_inherited_or_own(): void
    {
        $capability = Capability::factory()->create(['level' => '1', 'effect' => 'x']);
        $c1 = Condition::factory()->create(['name' => 'État A']);
        $c2 = Condition::factory()->create(['name' => 'État B']);
        $capability->conditions()->sync([$c1->id]);

        $d1 = CapabilityDegree::query()->create([
            'capability_id' => $capability->id,
            'position' => 1,
            'required_level' => 5,
            'inherits_conditions' => true,
        ]);

        $d2 = CapabilityDegree::query()->create([
            'capability_id' => $capability->id,
            'position' => 2,
            'required_level' => 9,
            'inherits_conditions' => false,
        ]);
        $d2->conditions()->sync([$c2->id]);

        $capability->refresh()->load(['degrees.conditions', 'conditions']);
        $resolved = app(CapabilityDegreeResolver::class)->resolveAll($capability);

        $this->assertSame([$c1->id], $resolved[1]['condition_ids']);
        $this->assertSame('base', $resolved[1]['conditions_source']);
        $this->assertSame([$c2->id], $resolved[2]['condition_ids']);
        $this->assertSame('degree', $resolved[2]['conditions_source']);
        $this->assertNotNull($d1->id);
    }

    public function test_select_for_level(): void
    {
        $capability = Capability::factory()->create(['level' => '1', 'pa' => '1']);
        CapabilityDegree::query()->create([
            'capability_id' => $capability->id,
            'position' => 1,
            'required_level' => 5,
            'pa' => '2',
        ]);
        CapabilityDegree::query()->create([
            'capability_id' => $capability->id,
            'position' => 2,
            'required_level' => 11,
            'pa' => '3',
        ]);

        $capability->refresh()->load(['degrees.conditions', 'conditions']);
        $resolver = app(CapabilityDegreeResolver::class);

        $this->assertSame('1', $resolver->selectForLevel($capability, 3)['properties']['pa']);
        $this->assertSame('2', $resolver->selectForLevel($capability, 5)['properties']['pa']);
        $this->assertSame('2', $resolver->selectForLevel($capability, 10)['properties']['pa']);
        $this->assertSame('3', $resolver->selectForLevel($capability, 11)['properties']['pa']);
        $this->assertSame('3', $resolver->selectForLevel($capability, 99)['properties']['pa']);
    }

    public function test_null_booleans_inherit_instead_of_becoming_false(): void
    {
        $capability = Capability::factory()->create([
            'level' => '1',
            'ritual_available' => true,
            'po_editable' => true,
            'pa_from_wakfu_reserve' => false,
            'effect' => 'Base',
        ]);

        CapabilityDegree::query()->create([
            'capability_id' => $capability->id,
            'position' => 1,
            'required_level' => 10,
            'effect' => 'Palier 10',
        ]);

        $capability->refresh()->load(['degrees.conditions', 'conditions']);
        $resolved = app(CapabilityDegreeResolver::class)->resolveAll($capability);

        $this->assertNull($resolved[1]['raw']['ritual_available']);
        $this->assertNull($resolved[1]['raw']['po_editable']);
        $this->assertNull($resolved[1]['raw']['pa_from_wakfu_reserve']);
        $this->assertTrue($resolved[1]['properties']['ritual_available']);
        $this->assertTrue($resolved[1]['properties']['po_editable']);
        $this->assertFalse($resolved[1]['properties']['pa_from_wakfu_reserve']);
        $this->assertSame('base', $resolved[1]['property_sources']['ritual_available']);
        $this->assertSame('base', $resolved[1]['property_sources']['po_editable']);
        $this->assertSame('base', $resolved[1]['property_sources']['pa_from_wakfu_reserve']);
    }
}
