<?php

declare(strict_types=1);

namespace Tests\Unit\Spell;

use App\Models\Entity\Spell;
use App\Models\SpellDegree;
use App\Services\Spell\SpellUsageDefaultsFiller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SpellUsageDefaultsFillerTest extends TestCase
{
    use RefreshDatabase;

    public function test_fills_area_from_first_degree_and_casting_time_defaults(): void
    {
        $spell = Spell::factory()->create([
            'area' => null,
            'duration' => null,
            'casting_time' => null,
            'po_min' => '1',
            'po_max' => '4',
        ]);

        SpellDegree::factory()->create([
            'spell_id' => $spell->id,
            'position' => 1,
            'required_level' => 1,
            'area' => 'cross-0-1',
            'duration' => '2 tours',
            'casting_time' => null,
            'po_min' => '1',
            'po_max' => '4',
        ]);

        $stats = app(SpellUsageDefaultsFiller::class)->fill();

        $spell->refresh();
        $this->assertSame('cross-0-1', $spell->area);
        $this->assertSame('2 tours', $spell->duration);
        $this->assertSame(SpellUsageDefaultsFiller::DEFAULT_CASTING_TIME, $spell->casting_time);
        $this->assertGreaterThan(0, $stats['spells_area']);
        $this->assertGreaterThan(0, $stats['spells_casting_time']);
        $this->assertGreaterThan(0, $stats['spells_duration']);

        $degree = $spell->degrees()->first();
        $this->assertNotNull($degree);
        $this->assertSame(SpellUsageDefaultsFiller::DEFAULT_CASTING_TIME, $degree->casting_time);
    }

    public function test_uses_point_when_no_degree_area(): void
    {
        $spell = Spell::factory()->create([
            'area' => null,
            'casting_time' => null,
            'po_min' => '0',
            'po_max' => '0',
        ]);

        app(SpellUsageDefaultsFiller::class)->fill();

        $spell->refresh();
        $this->assertSame(SpellUsageDefaultsFiller::DEFAULT_AREA, $spell->area);
        $this->assertSame(SpellUsageDefaultsFiller::DEFAULT_CASTING_TIME, $spell->casting_time);
    }
}
