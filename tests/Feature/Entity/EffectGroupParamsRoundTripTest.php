<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Effect;
use App\Models\EffectDegree;
use App\Models\Entity\Spell;
use App\Models\SubEffect;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class EffectGroupParamsRoundTripTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    public function test_spell_group_save_keeps_conditions_trigger_and_value(): void
    {
        $gm = User::factory()->createOne(['role' => User::ROLE_GAME_MASTER]);
        $spell = Spell::factory()->create([
            'created_by' => $gm->id,
            'write_level' => 0,
        ]);
        $effect = Effect::query()->create([
            'name' => 'Glyphe',
            'target_type' => Effect::TARGET_DIRECT,
        ]);
        $degree = EffectDegree::query()->create([
            'effect_id' => $effect->id,
            'degree' => 1,
            'area' => 'point',
        ]);
        $sub = SubEffect::query()->create([
            'slug' => 'autre-groupe-'.uniqid(),
            'type_slug' => 'autre',
            'template_text' => '[value]',
            'variables_allowed' => ['value'],
            'param_schema' => [],
        ]);
        $spell->effects()->attach($effect->id);

        $this->actingAs($gm)
            ->patchJson(route('entities.spells.updateEffectGroup', [$spell, $effect]), [
                'common' => [
                    'name' => 'Glyphe',
                    'description' => null,
                    'target_type' => 'direct',
                ],
                'degrees' => [[
                    'id' => $degree->id,
                    'slug' => null,
                    'area' => 'point',
                    'required_creature_level' => null,
                    'effect_sub_effects' => [[
                        'sub_effect_id' => $sub->id,
                        'order' => 0,
                        'scope' => 'general',
                        'params' => [
                            'value' => 'Indéplaçable.',
                            'trigger_turn' => 2,
                            'applies_to' => 'targets',
                            'conditions' => [[
                                'left' => '[pa]',
                                'op' => '>=',
                                'right' => '1',
                                'join' => 'AND',
                            ]],
                        ],
                    ]],
                ]],
            ])
            ->assertOk();

        $stored = $degree->effectSubEffects()->first();
        $this->assertNotNull($stored);
        $this->assertSame('Indéplaçable.', $stored->params['value'] ?? null);
        $this->assertSame(2, $stored->params['trigger_turn'] ?? null);
        $this->assertSame('targets', $stored->params['applies_to'] ?? null);
        $this->assertSame('[pa]', $stored->params['conditions'][0]['left'] ?? null);
    }
}
