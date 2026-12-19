<?php

declare(strict_types=1);

namespace Tests\Feature\Npc;

use App\Models\Entity\Breed;
use App\Models\Entity\Capability;
use App\Models\Entity\Language;
use App\Models\Entity\Npc;
use App\Models\Entity\Specialization;
use App\Models\Entity\Spell;
use App\Models\User;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerApplier;
use App\Support\Npc\Career\NpcCareerMigrator;
use App\Support\Npc\Career\NpcCareerResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Carrière PNJ : barème, sac, changement de classe, reprise d’une fiche déjà saisie.
 */
class NpcCareerTest extends TestCase
{
    use RefreshDatabase;

    public function test_class_slot_outside_breed_is_refused(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $breed = Breed::factory()->create();
        $allowed = Spell::factory()->create(['state' => 'playable']);
        $foreign = Spell::factory()->create(['state' => 'playable']);
        $breed->spells()->attach($allowed->id, [
            'character_level' => 1,
            'slot_index' => 1,
            'choice_order' => 0,
        ]);
        $npc = Npc::factory()->create(['breed_id' => $breed->id, 'state' => Npc::STATE_DRAFT]);

        $this->actingAs($admin)
            ->patch(route('entities.npcs.update', $npc), [
                'career' => [
                    'levels' => [
                        '1' => [
                            'spells' => [['slot' => 1, 'spell_id' => $foreign->id]],
                        ],
                    ],
                ],
            ])
            ->assertSessionHasErrors();
    }

    public function test_bag_addition_is_accepted_and_marks_adjusted(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $capability = Capability::factory()->create(['state' => 'playable']);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);
        $npc->creature?->update(['level' => 5]);

        $this->actingAs($admin)
            ->patch(route('entities.npcs.update', $npc), [
                'career' => [
                    'levels' => [
                        '4' => [
                            'additions' => [
                                ['type' => 'capability', 'id' => $capability->id],
                            ],
                        ],
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $npc->refresh();
        $career = NpcCareer::fromArray($npc->career);
        $this->assertTrue($career->isAdjusted());
        $this->assertSame($capability->id, $npc->career['levels']['4']['additions'][0]['id'] ?? null);
    }

    public function test_changing_breed_clears_class_spells_and_keeps_bag(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $first = Breed::factory()->create();
        $second = Breed::factory()->create();
        $classSpell = Spell::factory()->create(['state' => 'playable']);
        $first->spells()->attach($classSpell->id, [
            'character_level' => 1,
            'slot_index' => 1,
            'choice_order' => 0,
        ]);
        $bag = Capability::factory()->create(['state' => 'playable']);
        $npc = Npc::factory()->create([
            'breed_id' => $first->id,
            'state' => Npc::STATE_DRAFT,
            'career' => [
                'levels' => [
                    '1' => [
                        'spells' => [['slot' => 1, 'spell_id' => $classSpell->id]],
                    ],
                    '2' => [
                        'additions' => [['type' => 'capability', 'id' => $bag->id]],
                    ],
                ],
            ],
        ]);
        $npc->creature?->update(['level' => 2]);
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed', 'specialization']));

        $this->actingAs($admin)
            ->patch(route('entities.npcs.update', $npc), [
                'breed_id' => $second->id,
            ])
            ->assertSessionHasNoErrors();

        $npc->refresh();
        $this->assertArrayNotHasKey('spells', $npc->career['levels']['1'] ?? []);
        $this->assertSame($bag->id, $npc->career['levels']['2']['additions'][0]['id'] ?? null);
        $this->assertSame(0, $npc->spells()->count());
    }

    public function test_specialization_quota_is_enforced(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $specialization = Specialization::factory()->create(['name' => 'Voleur·euse', 'state' => 'playable']);
        $signature = Capability::factory()->create(['name' => 'Crochetage', 'state' => 'playable']);
        $pickA = Capability::factory()->create(['name' => 'Déguisement', 'state' => 'playable']);
        $pickB = Capability::factory()->create(['name' => 'Illusion mineure', 'state' => 'playable']);
        $specialization->capabilities()->attach($signature->id, ['level' => 1]);
        $specialization->capabilities()->attach($pickA->id, ['level' => 1]);
        $specialization->capabilities()->attach($pickB->id, ['level' => 1]);
        $npc = Npc::factory()->create([
            'specialization_id' => $specialization->id,
            'state' => Npc::STATE_DRAFT,
        ]);

        $this->actingAs($admin)
            ->patch(route('entities.npcs.update', $npc), [
                'career' => [
                    'levels' => [
                        '1' => [
                            'capabilities' => [$pickA->id, $pickB->id],
                        ],
                    ],
                ],
            ])
            ->assertSessionHasErrors();
    }

    public function test_migrator_keeps_spells_languages_and_scores(): void
    {
        $breed = Breed::factory()->create();
        $spell = Spell::factory()->create(['state' => 'playable']);
        $breed->spells()->attach($spell->id, [
            'character_level' => 1,
            'slot_index' => 1,
            'choice_order' => 0,
        ]);
        Language::factory()->create(['name' => 'Commun']);
        $extra = Language::factory()->create(['name' => 'Brâkmarien']);
        $npc = Npc::factory()->create(['breed_id' => $breed->id, 'career' => null]);
        $npc->creature?->update([
            'level' => 3,
            'strong' => '14',
            'intel' => '8',
            'agi' => '12',
            'chance' => '10',
            'sagesse' => '8',
            'vitality' => '11',
        ]);
        $npc->spells()->attach($spell->id, ['character_level' => 1, 'slot_index' => 1]);
        $npc->languages()->attach($extra->id, ['sort_order' => 1]);

        $career = app(NpcCareerMigrator::class)->fromNpc($npc->fresh(['spells', 'languages', 'creature.creatureTraits', 'specialization']));
        $npc->career = $career->toArray();
        $npc->save();
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed', 'specialization']));

        $npc->refresh();
        $this->assertSame($spell->id, $npc->career['levels']['1']['spells'][0]['spell_id'] ?? null);
        $this->assertSame($extra->id, $npc->career['levels']['1']['additions'][0]['id'] ?? null);
        $this->assertSame('14', (string) $npc->creature?->fresh()->strong);
        $this->assertTrue($npc->spells()->where('spells.id', $spell->id)->exists());
        $this->assertTrue($npc->languages()->where('languages.id', $extra->id)->exists());

        $presented = app(NpcCareerResolver::class)->present(
            NpcCareer::fromArray($npc->career),
            app(NpcCareerApplier::class)->context($npc),
        );
        $this->assertSame(14, $presented['scores_by_level'][3]['strong']['value']);
        $this->assertTrue($presented['scores_by_level'][3]['strong']['forced']);
    }

    public function test_negative_ability_grants_are_refused(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);

        $this->actingAs($admin)
            ->patch(route('entities.npcs.update', $npc), [
                'career' => [
                    'levels' => [
                        '4' => [
                            'ability' => [
                                'mode' => 'points',
                                'grants' => ['strong' => 4, 'intel' => -2],
                            ],
                        ],
                    ],
                ],
            ])
            ->assertSessionHasErrors();
    }

    public function test_forced_score_out_of_range_is_refused(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_DRAFT]);

        $this->actingAs($admin)
            ->patch(route('entities.npcs.update', $npc), [
                'career' => [
                    'levels' => [
                        '2' => [
                            'stats' => [
                                'strong' => ['mode' => 'forced', 'value' => 99],
                            ],
                        ],
                    ],
                ],
            ])
            ->assertSessionHasErrors();
    }

    public function test_player_sees_career_sheet_without_raw_career_or_draft_names(): void
    {
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $draft = Capability::factory()->create([
            'name' => 'Secret de MJ',
            'state' => 'draft',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $npc = Npc::factory()->create([
            'state' => Npc::STATE_PLAYABLE,
            'career' => [
                'levels' => [
                    '4' => [
                        'additions' => [['type' => 'capability', 'id' => $draft->id]],
                    ],
                ],
            ],
        ]);
        $npc->creature?->update(['level' => 5, 'state' => Npc::STATE_PLAYABLE]);

        $this->actingAs($player)
            ->get(route('entities.npcs.show', $npc))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('npc.data.career', null)
                ->where('npc.data.career_sheet.presented.capabilities', fn ($rows) => collect($rows)->every(
                    fn ($row) => ($row['name'] ?? '') !== 'Secret de MJ'
                )));
    }

    public function test_guest_does_not_see_draft_career_names(): void
    {
        $draft = Capability::factory()->create([
            'name' => 'Secret de MJ',
            'state' => 'draft',
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $npc = Npc::factory()->create([
            'state' => Npc::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
            'career' => [
                'levels' => [
                    '4' => [
                        'additions' => [['type' => 'capability', 'id' => $draft->id]],
                    ],
                ],
            ],
        ]);
        $npc->creature?->update(['level' => 5, 'state' => Npc::STATE_PLAYABLE, 'read_level' => User::ROLE_GUEST]);

        $this->get(route('entities.npcs.show', $npc))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('npc.data.career', null)
                ->where('npc.data.career_sheet.presented.capabilities', fn ($rows) => collect($rows)->every(
                    fn ($row) => ($row['name'] ?? '') !== 'Secret de MJ'
                )));
    }

    public function test_player_cannot_update_career(): void
    {
        $player = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $npc = Npc::factory()->create(['state' => Npc::STATE_PLAYABLE]);

        $this->actingAs($player)
            ->patch(route('entities.npcs.update', $npc), [
                'career' => ['levels' => ['1' => ['style' => 'ombre']]],
            ])
            ->assertForbidden();
    }

    public function test_catalog_entities_include_career_sheet(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create([
            'state' => Npc::STATE_PLAYABLE,
            'career' => ['levels' => ['1' => ['scores' => [
                'strong' => 14, 'intel' => 10, 'agi' => 10, 'chance' => 8, 'sagesse' => 8, 'vitality' => 8,
            ]]]],
        ]);

        $this->actingAs($admin)
            ->getJson('/api/tables/npcs?format=entities&limit=5&whitelist[]='.$npc->id)
            ->assertOk()
            ->assertJsonPath('entities.0.id', $npc->id)
            ->assertJsonPath('entities.0.career_sheet.presented.scores_by_level.1.strong.value', 14);
    }

    public function test_edit_keeps_career_level_keys(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = Npc::factory()->create([
            'state' => Npc::STATE_DRAFT,
            'career' => [
                'levels' => [
                    '1' => ['scores' => [
                        'strong' => 8, 'intel' => 8, 'agi' => 8, 'chance' => 8, 'sagesse' => 8, 'vitality' => 8,
                    ]],
                    '3' => ['style' => 'arcaniste'],
                    '7' => ['spells' => [['slot' => 1, 'spell_id' => 1]]],
                ],
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('entities.npcs.edit', $npc))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('npc.data.career.levels.3.style', 'arcaniste')
                ->where('npc.data.career.levels.7.spells.0.slot', 1)
                ->missing('npc.data.career.levels.0'));
    }

    public function test_style_choice_prunes_other_style_capabilities(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $specialization = Specialization::factory()->create(['name' => 'Érudit', 'state' => 'playable']);
        $keep = Capability::factory()->create(['name' => 'Aura magique de l\'arcaniste', 'state' => 'playable']);
        $drop = Capability::factory()->create(['name' => 'Localiser un objet', 'state' => 'playable']);
        $specialization->capabilities()->attach([$keep->id, $drop->id]);
        $npc = Npc::factory()->create([
            'specialization_id' => $specialization->id,
            'state' => Npc::STATE_DRAFT,
        ]);

        $this->actingAs($admin)
            ->patch(route('entities.npcs.update', $npc), [
                'career' => [
                    'levels' => [
                        '3' => [
                            'style' => 'arcaniste',
                            'capabilities' => [$keep->id, $drop->id],
                        ],
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $npc->refresh();
        $this->assertSame('arcaniste', $npc->career['levels']['3']['style'] ?? null);
        $this->assertSame([$keep->id], $npc->career['levels']['3']['capabilities'] ?? null);
    }

    public function test_unknown_level_is_dropped_from_career(): void
    {
        $career = NpcCareer::fromArray([
            'levels' => [
                '21' => ['additions' => [['type' => 'tool', 'label' => 'corde']]],
                '1' => ['additions' => [['type' => 'tool', 'label' => 'corde']]],
            ],
        ]);
        $this->assertArrayNotHasKey(21, $career->levels());
        $this->assertSame('corde', $career->level(1)['additions'][0]['label']);
    }
}
