<?php

namespace Tests\Feature\Entity;

use App\Models\Entity\Creature;
use App\Models\Entity\Monster;
use App\Models\Entity\Spell;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests d'intégration pour le modèle Monster
 *
 * Vérifie que le modèle fonctionne correctement avec ses relations
 */
class MonsterModelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test de création d'un monstre via factory
     */
    public function test_monster_factory_creates_valid_monster(): void
    {
        $user = User::factory()->create();
        $creature = Creature::factory()->create([
            'created_by' => $user->id,
        ]);

        $monster = Monster::factory()->create([
            'creature_id' => $creature->id,
        ]);

        $this->assertNotNull($monster);
        $this->assertNotNull($monster->id);
        $this->assertEquals($creature->id, $monster->creature_id);
    }

    /**
     * Test de la relation creature
     */
    public function test_monster_has_creature_relation(): void
    {
        $user = User::factory()->create();
        $creature = Creature::factory()->create([
            'created_by' => $user->id,
        ]);

        $monster = Monster::factory()->create([
            'creature_id' => $creature->id,
        ]);

        $this->assertNotNull($monster->creature);
        $this->assertEquals($creature->id, $monster->creature->id);
    }

    /**
     * Test de la relation spellInvocations (many-to-many)
     */
    public function test_monster_has_spell_invocations_relation(): void
    {
        $user = User::factory()->create();
        $creature = Creature::factory()->create([
            'created_by' => $user->id,
        ]);
        $monster = Monster::factory()->create([
            'creature_id' => $creature->id,
        ]);

        $spell1 = Spell::factory()->create([
            'created_by' => $user->id,
        ]);
        $spell2 = Spell::factory()->create([
            'created_by' => $user->id,
        ]);

        $monster->spellInvocations()->sync([$spell1->id, $spell2->id]);

        $monster->refresh();
        $this->assertCount(2, $monster->spellInvocations);
        $this->assertTrue($monster->spellInvocations->contains($spell1));
        $this->assertTrue($monster->spellInvocations->contains($spell2));
    }

    /**
     * Une fiche JDR sans id DofusDB ouvre la fiche du jeu qui porte le même nom.
     */
    public function test_a_sheet_without_dofusdb_id_links_the_same_name_that_has_one(): void
    {
        $user = User::factory()->create();
        $sourceCreature = Creature::factory()->create([
            'created_by' => $user->id,
            'name' => 'Bouftou lien',
        ]);
        $sheetCreature = Creature::factory()->create([
            'created_by' => $user->id,
            'name' => 'Bouftou lien',
        ]);
        Monster::factory()->create([
            'creature_id' => $sourceCreature->id,
            'dofusdb_id' => '101',
        ]);
        $sheet = Monster::factory()->create([
            'creature_id' => $sheetCreature->id,
            'dofusdb_id' => null,
        ]);

        $sheet->load('creature');

        $this->assertNull($sheet->dofusdb_id);
        $this->assertSame('101', $sheet->dofusdbLinkId());
    }
}
