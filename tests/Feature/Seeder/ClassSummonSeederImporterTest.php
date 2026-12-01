<?php

declare(strict_types=1);

namespace Tests\Feature\Seeder;

use App\Models\Entity\Creature;
use App\Models\Entity\Monster;
use App\Models\Entity\Spell;
use App\Models\Type\SpellType;
use App\Services\Seeder\Monster\ClassSummonCatalog;
use App\Services\Seeder\Monster\ClassSummonSeederImporter;
use Database\Seeders\Entity\ConditionSeeder;
use Database\Seeders\Entity\CreatureTraitSeeder;
use Database\Seeders\SubEffectSeeder;
use Tests\TestCase;

final class ClassSummonSeederImporterTest extends TestCase
{
    public function test_imports_twenty_summons_and_is_idempotent(): void
    {
        $this->seed(SubEffectSeeder::class);
        $this->seed(CreatureTraitSeeder::class);
        $this->seed(ConditionSeeder::class);
        $this->seedSpellTypes();

        $importer = app(ClassSummonSeederImporter::class);
        $expected = count(ClassSummonCatalog::load()->entries());
        $first = $importer->import();

        $this->assertCount($expected, $first['created']);
        $this->assertSame([], $first['updated']);
        $this->assertSame([], $first['skipped']);

        $tofu = Monster::query()->where('official_id', 'jdr:summon:tofu')->first();
        $this->assertNotNull($tofu);
        $this->assertSame('playable', $tofu->state);
        $this->assertFalse($tofu->auto_update);
        $this->assertSame(1, $tofu->size);
        $creature = $tofu->creature;
        $this->assertNotNull($creature);
        $this->assertSame('Tofu', $creature->name);
        $this->assertSame('1-20', $creature->level);
        $this->assertSame('{1:8, 4:12, 11:16}', $creature->life);
        $this->assertSame('{1:10, 4:11, 11:12}', $creature->ca);
        $this->assertSame('{1:12, 4:14, 11:16}', $creature->agi);
        $this->assertSame('1', $creature->pm);
        $this->assertSame('3', $creature->pa);
        $this->assertSame(0, $creature->hostility);
        $this->assertSame('https://api.dofusdb.fr/img/monsters/9.png', $creature->image);
        $this->assertSame(Creature::STATE_PLAYABLE, $creature->state);
        $this->assertSame(1, $creature->spells()->count());
        $this->assertTrue($creature->creatureTraits()->where('name', 'Petite taille')->exists());
        $this->assertSame(0, $creature->conditions()->count());

        $chaton = Monster::query()->where('official_id', 'jdr:summon:ecaflip-chaton')->with('creature')->first();
        $this->assertSame('5-20', $chaton?->creature?->level);
        $this->assertSame('{4:12, 11:16}', $chaton?->creature?->life);
        $this->assertSame('{4:14, 11:16}', $chaton?->creature?->chance);

        $sulfenix = Monster::query()->where('official_id', 'jdr:summon:osamodas-sulfenix')->with('creature')->first();
        $this->assertSame('13-20', $sulfenix?->creature?->level);
        $this->assertSame('16', $sulfenix?->creature?->life);
        $this->assertSame('16', $sulfenix?->creature?->intel);

        $bec = $creature->spells()->first();
        $this->assertSame(Spell::CATEGORY_CREATURE, $bec?->category);
        $this->assertSame('jdr:summon:tofu:action', $bec?->official_id);
        $this->assertSame(Spell::STATE_PLAYABLE, $bec?->state);
        $this->assertTrue($bec?->spellTypes()->where('name', 'Dégâts')->exists());

        $gardienne = Monster::query()->where('official_id', 'jdr:summon:steamer-gardienne')->with([
            'creature.spells.effects.degrees.effectSubEffects.subEffect',
            'creature.conditions',
        ])->first();
        $this->assertNotNull($gardienne);
        $soin = $gardienne->creature?->spells->first();
        $this->assertSame(
            'soigner',
            $soin?->effects->first()?->degrees->first()?->effectSubEffects->first()?->subEffect?->slug
        );
        $this->assertTrue($gardienne->creature?->conditions->contains('name', 'Indéplaçable'));

        $double = Monster::query()->where('official_id', 'jdr:summon:sram-double')->with('creature.conditions')->first();
        $this->assertTrue($double?->creature?->conditions->contains('name', 'Invisible'));

        $second = $importer->import();
        $this->assertSame([], $second['created']);
        $this->assertCount($expected, $second['updated']);
        $this->assertSame(
            $expected,
            Monster::query()->where('official_id', 'like', 'jdr:summon:%')->count()
        );
        $this->assertSame(
            $expected,
            Spell::query()->where('category', Spell::CATEGORY_CREATURE)->where('state', Spell::STATE_PLAYABLE)->count()
        );
        $this->assertSame('{1:8, 4:12, 11:16}', $tofu->creature?->fresh()->life);
        $this->assertCount($expected, ClassSummonCatalog::load()->entries());
    }

    private function seedSpellTypes(): void
    {
        foreach (['Dégâts', 'Amélioration', 'Entrave', 'Placement', 'Soin', 'Protection', 'Invocation', 'Tank'] as $name) {
            SpellType::factory()->create([
                'name' => $name,
                'state' => SpellType::STATE_PLAYABLE,
                'read_level' => 0,
                'write_level' => 3,
                'created_by' => null,
                'show_in_catalog' => true,
            ]);
        }
    }
}
