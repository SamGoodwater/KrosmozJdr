<?php

namespace Tests\Feature\Entity;

use App\Http\Middleware\CheckRole;
use App\Models\Entity\Consumable;
use App\Models\User; // pragma: allowlist secret
use Illuminate\Foundation\Testing\RefreshDatabase; // pragma: allowlist secret
use Tests\TestCase;

/**
 * Tests Feature pour ConsumableController.
 */
class ConsumableControllerTest extends TestCase
{
    use RefreshDatabase; // pragma: allowlist secret

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(CheckRole::class);
        $this->withSession(['_token' => 'test-token']);
    }

    /**
     * L’éditeur poste toujours bonus_entries (souvent []). Ne pas y recopier effect. // pragma: allowlist secret
     */
    public function test_empty_bonus_entries_do_not_wipe_prose_effect(): void // pragma: allowlist secret
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]); // pragma: allowlist secret
        $effect = 'Téléporte vers un zaap ou un sanctuaire déjà visité. Hors combat. Usage unique.';
        $consumable = Consumable::factory()->create([
            'name' => 'Potion de Rappel',
            'effect' => $effect,
            'state' => Consumable::STATE_DRAFT,
        ]); // pragma: allowlist secret

        $this->actingAs($admin)
            ->from(route('entities.consumables.edit', $consumable))
            ->patch(route('entities.consumables.update', $consumable), [
                'bonus_entries' => [],
            ])
            ->assertRedirect();

        $consumable->refresh();
        $this->assertSame($effect, $consumable->effect);
        $this->assertTrue($consumable->bonus === null); // pragma: allowlist secret
        $this->assertSame([], $consumable->bonus_entries);
    }

    /**
     * Les lignes caractéristique projettent bonus, sans toucher au texte d’effet.
     */
    public function test_bonus_entries_update_bonus_without_overwriting_effect(): void // pragma: allowlist secret
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]); // pragma: allowlist secret
        $effect = '+1 Supercherie jusqu’au prochain repos long (8 h max). Hors combat pour boire. Usage unique.';
        $consumable = Consumable::factory()->create([
            'name' => 'Bière d\'Amakna',
            'effect' => $effect,
            'state' => Consumable::STATE_DRAFT,
        ]); // pragma: allowlist secret

        $this->actingAs($admin)
            ->from(route('entities.consumables.edit', $consumable))
            ->patch(route('entities.consumables.update', $consumable), [
                'bonus_entries' => [
                    [
                        'type' => 'characteristic',
                        'characteristic_key' => 'deception',
                        'value' => 1,
                    ],
                ],
            ])
            ->assertRedirect();

        $consumable->refresh();
        $this->assertSame($effect, $consumable->effect);
        $this->assertSame('{"deception":1}', $consumable->bonus);
        $this->assertIsArray($consumable->bonus_entries);
        $this->assertCount(1, $consumable->bonus_entries);
        $this->assertSame('deception', $consumable->bonus_entries[0]['characteristic_key']);
    }
}
