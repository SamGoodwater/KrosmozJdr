<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Spell;

use App\Models\Entity\Spell;
use App\Support\Spell\SpellImageFallback;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Repli d’icône des sorts JDR sans image locale.
 */
class SpellImageFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_uses_same_name_dofus_image_when_jdr_spell_has_none(): void
    {
        SpellImageFallback::flush();
        Spell::factory()->create([
            'name' => 'Téléportation Miroir',
            'image' => 'https://example.test/teleport.png',
            'official_id' => null,
        ]);
        $jdr = Spell::factory()->create([
            'name' => 'Téléportation Miroir',
            'image' => null,
            'official_id' => 'jdr:xelor:teleportation-miroir',
        ]);

        $this->assertSame('https://example.test/teleport.png', SpellImageFallback::displayUrl($jdr));
    }

    public function test_keeps_own_image(): void
    {
        SpellImageFallback::flush();
        $spell = Spell::factory()->create([
            'name' => 'Aiguille Miroir',
            'image' => 'https://example.test/own.png',
        ]);

        $this->assertSame('https://example.test/own.png', SpellImageFallback::displayUrl($spell));
    }
}
