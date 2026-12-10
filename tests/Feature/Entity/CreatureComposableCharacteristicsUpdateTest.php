<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Persistance et validation des caractéristiques composables (monstre / PNJ).
 */
final class CreatureComposableCharacteristicsUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_monster_update_persists_creature_total_and_context(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();
        $creature = $monster->creature;
        $this->assertNotNull($creature);

        $this->actingAs($admin)
            ->from(route('entities.monsters.edit', $monster))
            ->patch(route('entities.monsters.update', $monster), [
                'ca' => '18',
                'ca_context' => '1',
                'life' => '95',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $creature->refresh();
        $this->assertSame('18', $creature->ca);
        $this->assertSame('1', $creature->ca_context);
        $this->assertSame('95', $creature->life);
    }

    public function test_monster_header_style_update_persists_pm_and_po(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create(['size' => 2]);
        $creature = $monster->creature;
        $this->assertNotNull($creature);

        $this->actingAs($admin)
            ->from(route('entities.monsters.edit', $monster))
            ->patch(route('entities.monsters.update', $monster), [
                'size' => 3,
                'level' => '6',
                'pm' => '4',
                'po' => '2',
                'pm_context' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $fresh = $monster->fresh();
        $this->assertSame(3, (int) $fresh->size);
        $creature->refresh();
        $this->assertSame('6', $creature->level);
        $this->assertSame('4', $creature->pm);
        $this->assertSame('2', $creature->po);
        $this->assertSame('1', $creature->pm_context);
    }

    public function test_monster_update_rejects_invalid_context_formula(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();

        $this->actingAs($admin)
            ->from(route('entities.monsters.edit', $monster))
            ->patch(route('entities.monsters.update', $monster), [
                'ca_context' => '{[5-8]}',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['ca_context']);
    }

    public function test_npc_update_rejects_malformed_total_formula(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create();

        $this->actingAs($admin)
            ->from(route('entities.npcs.edit', $npc))
            ->patch(route('entities.npcs.update', $npc), [
                'ini' => '{[niveau / 3}',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['ini']);
    }

    public function test_monster_update_persists_profile_masteries(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create([
            'acrobatics_mastery' => 0,
            'save_vitality_mastery' => 0,
        ]);

        $this->actingAs($admin)
            ->from(route('entities.monsters.edit', $monster))
            ->patch(route('entities.monsters.update', $monster), [
                'acrobatics_mastery' => 2,
                'save_vitality_mastery' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $monster->refresh();
        $this->assertSame(2, (int) $monster->acrobatics_mastery);
        $this->assertSame(1, (int) $monster->save_vitality_mastery);
    }

    public function test_explicit_total_priority_at_runtime_when_column_set(): void
    {
        $creature = Monster::factory()->create()->creature;
        $this->assertNotNull($creature);

        $creature->update([
            'ca' => '99',
            'ca_context' => '0',
            'level' => '5',
        ]);

        $this->assertTrue($creature->fresh()->hasExplicitTotal('ca'));
    }

    public function test_a_zero_total_is_stored_as_empty_so_the_formula_applies(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();

        $this->actingAs($admin)
            ->from(route('entities.monsters.edit', $monster))
            ->patch(route('entities.monsters.update', $monster), [
                'ca' => '0',
                'ca_context' => '2',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $creature = $monster->creature->fresh();
        $this->assertFalse($creature->hasExplicitTotal('ca'));
        $this->assertNull($creature->ca);
        $this->assertSame('2', $creature->ca_context);
    }

    public function test_level_accepts_a_die_or_a_range_and_rejects_a_mix_or_a_reversed_range(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();

        $this->actingAs($admin)
            ->from(route('entities.monsters.edit', $monster))
            ->patch(route('entities.monsters.update', $monster), [
                'level' => '{[niveau]/3}d10',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame('{[niveau]/3}d10', $monster->creature->fresh()->level);

        $this->actingAs($admin)
            ->from(route('entities.monsters.edit', $monster))
            ->patch(route('entities.monsters.update', $monster), [
                'level' => '1-5',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->from(route('entities.monsters.edit', $monster))
            ->patch(route('entities.monsters.update', $monster), [
                'level' => '1d6-3',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['level']);

        $this->actingAs($admin)
            ->from(route('entities.monsters.edit', $monster))
            ->patch(route('entities.monsters.update', $monster), [
                'level' => '5|1',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['level']);

        $this->actingAs($admin)
            ->from(route('entities.monsters.edit', $monster))
            ->patch(route('entities.monsters.update', $monster), [
                'level' => '1|7',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame('1|7', $monster->creature->fresh()->level);

        $this->actingAs($admin)
            ->from(route('entities.monsters.edit', $monster))
            ->patch(route('entities.monsters.update', $monster), [
                'level' => '2;4;5;7',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->from(route('entities.monsters.edit', $monster))
            ->patch(route('entities.monsters.update', $monster), [
                'level' => '{[niveau]}-{[level]}',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['level']);
    }
}
