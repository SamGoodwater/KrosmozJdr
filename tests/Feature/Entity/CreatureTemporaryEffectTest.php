<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\CreatureTemporaryEffect;
use App\Models\Entity\Capability;
use App\Models\Entity\Consumable;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Models\Entity\Spell;
use App\Models\SpellDegree;
use App\Models\SpellDegreeEffect;
use App\Models\SubEffect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Consommation, pose et retrait des effets temporaires.
 */
class CreatureTemporaryEffectTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_consume_and_keep_effect_after_reload(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => 'playable']);
        $bread = Consumable::factory()->create([
            'name' => 'Pain de force',
            'state' => 'playable',
            'duration' => '1 heure',
            'effect' => '+2 Force',
        ]);
        $this->attachBoost($bread, 'booster', 'strong', '2');
        $npc->creature->consumables()->attach($bread->id, ['quantity' => 2]);

        $this->actingAs($admin)
            ->postJson(route('entities.npcs.consumeConsumable', [$npc, $bread]))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('temporary_effects.0.name', 'Pain de force');

        $row = $npc->creature->fresh()->consumables()->whereKey($bread->id)->first();
        $this->assertNotNull($row);
        $this->assertSame(1, (int) $row->pivot->quantity);
        $effect = CreatureTemporaryEffect::query()->where('creature_id', $npc->creature_id)->first();
        $this->assertNotNull($effect);
        $this->assertSame(CreatureTemporaryEffect::SOURCE_CONSUMABLE, $effect->source_type);
        $this->assertEquals(2.0, (float) (($effect->payload['bonuses']['strong_consumable'] ?? 0)));

        $this->actingAs($admin)
            ->getJson(route('entities.creatures.temporaryEffects', $npc->creature_id))
            ->assertOk()
            ->assertJsonPath('effects.0.duration', '1 heure');
    }

    public function test_spell_from_another_caster_is_stored_on_the_target(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $target = Npc::factory()->create(['state' => 'playable']);
        $caster = Monster::factory()->create(['state' => 'playable']);
        $spell = Spell::factory()->create(['name' => 'Bénédiction', 'state' => 'playable']);
        $this->attachBoost($spell, 'booster', 'strong', '1', withSpellId: true);

        $this->actingAs($admin)
            ->postJson(route('entities.npcs.applyTemporaryEffect', $target), [
                'source_type' => 'spell',
                'source_id' => $spell->id,
                'caster_kind' => 'monster',
                'caster_id' => $caster->id,
            ])
            ->assertOk()
            ->assertJsonPath('temporary_effects.0.caster_name', $caster->creature->name);

        $effect = CreatureTemporaryEffect::query()->where('creature_id', $target->creature_id)->first();
        $this->assertNotNull($effect);
        $this->assertSame(CreatureTemporaryEffect::SOURCE_SPELL, $effect->source_type);
        $this->assertSame((int) $caster->creature_id, (int) $effect->caster_creature_id);
    }

    public function test_admin_can_apply_capability_and_remove_effect(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create(['state' => 'playable']);
        $capability = Capability::factory()->create([
            'name' => 'Cri de guerre',
            'state' => 'playable',
            'duration' => '3 tours',
            'effect' => 'Les alliés se sentent plus forts.',
        ]);

        $this->actingAs($admin)
            ->postJson(route('entities.monsters.applyTemporaryEffect', $monster), [
                'source_type' => 'capability',
                'source_id' => $capability->id,
            ])
            ->assertOk()
            ->assertJsonPath('temporary_effects.0.name', 'Cri de guerre');

        $effectId = CreatureTemporaryEffect::query()->where('creature_id', $monster->creature_id)->value('id');
        $this->assertNotNull($effectId);

        $this->actingAs($admin)
            ->deleteJson(route('entities.monsters.removeTemporaryEffect', [$monster, $effectId]))
            ->assertOk();

        $this->assertSame(0, CreatureTemporaryEffect::query()->where('creature_id', $monster->creature_id)->count());
    }

    public function test_healing_consumable_returns_immediate_heal(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => 'playable']);
        $bread = Consumable::factory()->create([
            'name' => 'Pain de soin',
            'state' => 'playable',
            'duration' => 'Instantané',
            'effect' => 'Restaure 3 PV. Hors combat uniquement.',
            'bonus' => '{"life_points_restore":3}',
        ]);
        $npc->creature->consumables()->attach($bread->id, ['quantity' => 1]);

        $this->actingAs($admin)
            ->postJson(route('entities.npcs.consumeConsumable', [$npc, $bread]))
            ->assertOk()
            ->assertJsonPath('immediate_heal', 3)
            ->assertJsonPath('temporary_effects', []);

        $this->assertSame(0, $npc->creature->fresh()->consumables()->whereKey($bread->id)->count());
        $this->assertSame(0, CreatureTemporaryEffect::query()->where('creature_id', $npc->creature_id)->count());
    }

    public function test_consume_stores_instant_and_rest_long_durations(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => 'playable']);
        $heal = Consumable::factory()->create([
            'name' => 'Potion de Mini Soin',
            'state' => 'playable',
            'duration' => 'Instantané',
            'effect' => 'Restaure 1 PV. Hors combat uniquement.',
            'bonus' => '{"life_points_restore":1}',
        ]);
        $beer = Consumable::factory()->create([
            'name' => 'Bière d\'Amakna',
            'state' => 'playable',
            'duration' => 'Jusqu’au prochain repos long (8 h max)',
            'effect' => '+1 Supercherie',
            'bonus' => '{"deception":1}',
        ]);
        $npc->creature->consumables()->attach($heal->id, ['quantity' => 1]);
        $npc->creature->consumables()->attach($beer->id, ['quantity' => 1]);

        $this->actingAs($admin)
            ->postJson(route('entities.npcs.consumeConsumable', [$npc, $heal]))
            ->assertOk()
            ->assertJsonPath('immediate_heal', 1)
            ->assertJsonPath('temporary_effects', []);

        $this->actingAs($admin)
            ->postJson(route('entities.npcs.consumeConsumable', [$npc, $beer]))
            ->assertOk()
            ->assertJsonPath('temporary_effects.0.duration', 'Jusqu’au prochain repos long (8 h max)')
            ->assertJsonMissingPath('temporary_effects.1');
        $this->assertSame(1, CreatureTemporaryEffect::query()->where('creature_id', $npc->creature_id)->count());
    }

    public function test_empty_stored_duration_falls_back_to_source(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => 'playable']);
        $heal = Consumable::factory()->create([
            'name' => 'Pain d\'Incarnam',
            'state' => 'playable',
            'duration' => 'Instantané',
            'effect' => 'Restaure 1 PV. Hors combat uniquement.',
        ]);
        CreatureTemporaryEffect::query()->create([
            'creature_id' => $npc->creature_id,
            'source_type' => CreatureTemporaryEffect::SOURCE_CONSUMABLE,
            'source_id' => $heal->id,
            'caster_creature_id' => $npc->creature_id,
            'label' => 'Pain d\'Incarnam',
            'short_text' => 'Soin 1',
            'icon' => 'fa-solid fa-flask',
            'duration' => null,
            'payload' => ['bonuses' => [], 'condition_ids' => [], 'heal' => 1, 'temp' => 0, 'shield' => 0],
        ]);

        $this->actingAs($admin)
            ->getJson(route('entities.creatures.temporaryEffects', $npc->creature_id))
            ->assertOk()
            ->assertJsonPath('effects', []);

        $unknown = Consumable::factory()->create([
            'name' => 'Fiole brute',
            'state' => 'playable',
            'duration' => null,
            'effect' => 'Effet inconnu.',
        ]);
        CreatureTemporaryEffect::query()->create([
            'creature_id' => $npc->creature_id,
            'source_type' => CreatureTemporaryEffect::SOURCE_CONSUMABLE,
            'source_id' => $unknown->id,
            'caster_creature_id' => $npc->creature_id,
            'label' => 'Fiole brute',
            'short_text' => 'Effet inconnu.',
            'icon' => 'fa-solid fa-flask',
            'duration' => null,
            'payload' => ['bonuses' => [], 'condition_ids' => [], 'heal' => 0, 'temp' => 0, 'shield' => 0],
        ]);

        $this->actingAs($admin)
            ->getJson(route('entities.creatures.temporaryEffects', $npc->creature_id))
            ->assertOk()
            ->assertJsonPath('effects.0.duration', 'En cours')
            ->assertJsonMissingPath('effects.1');
    }

    public function test_guest_cannot_consume(): void
    {
        $npc = Npc::factory()->create(['state' => 'playable']);
        $bread = Consumable::factory()->create(['state' => 'playable']);
        $npc->creature->consumables()->attach($bread->id, ['quantity' => 1]);

        $this->postJson(route('entities.npcs.consumeConsumable', [$npc, $bread]))
            ->assertUnauthorized();
    }

    private function attachBoost(Consumable|Spell $owner, string $slug, string $characteristic, string $value, bool $withSpellId = false): void
    {
        $sub = SubEffect::query()->create([
            'slug' => $slug,
            'type_slug' => $slug,
            'template_text' => 'Bonus [value].',
            'variables_allowed' => ['value'],
            'param_schema' => ['action' => $slug],
        ]);
        $degree = SpellDegree::query()->create([
            'spell_id' => $withSpellId ? $owner->id : null,
            'degreeable_type' => $withSpellId ? null : 'consumable',
            'degreeable_id' => $withSpellId ? null : $owner->id,
            'position' => 1,
            'required_level' => 1,
            'inherits_effects' => false,
            'properties_source' => SpellDegree::PROPERTIES_SOURCE_OWN,
            'duration' => $owner->duration ?? '3 tours',
        ]);
        SpellDegreeEffect::query()->create([
            'spell_degree_id' => $degree->id,
            'sub_effect_id' => $sub->id,
            'order' => 0,
            'scope' => 'general',
            'params' => [
                'characteristic' => $characteristic,
                'value_formula' => $value,
            ],
        ]);
    }
}
