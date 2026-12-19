<?php

declare(strict_types=1);

namespace Tests\Feature\Npc;

use App\Models\Entity\Breed;
use App\Models\Entity\Language;
use App\Models\Entity\Npc;
use App\Models\Entity\Specialization;
use App\Models\User;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\Career\NpcCareerApplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Slots de maîtrises Full : langues de classe, choix de palier, ajouts, limite de métiers.
 */
class NpcMasteryTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_exposes_class_language_and_specialization_slots(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = $this->sramErudit();

        $this->actingAs($admin)
            ->get(route('entities.npcs.show', $npc))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('npc.data.career_sheet.masteries.language_slots.0.name', 'Argot des brigandins')
                ->where('npc.data.career_sheet.masteries.language_slots.0.imposed', true)
                ->where('npc.data.career_sheet.masteries.language_slots.1.name', '')
                ->has('npc.data.career_sheet.masteries.language_slots.2')
            );
    }

    public function test_pick_language_and_add_custom_mastery(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = $this->sramErudit();
        $brakmarien = Language::query()->where('name', 'Brakmarien')->firstOrFail();

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateMasteries', $npc), [
                'action' => 'pick_language',
                'level' => 1,
                'slot' => 0,
                'language_id' => $brakmarien->id,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('career_sheet.masteries.language_slots.1.name', 'Brakmarien');

        $this->actingAs($admin)
            ->patchJson(route('entities.npcs.updateMasteries', $npc), [
                'action' => 'add_extra',
                'type' => 'custom',
                'category' => 'Savoir-faire',
                'label' => 'Crochetage fin',
            ])
            ->assertOk()
            ->assertJsonPath('career_sheet.active.extras.0.category', 'Savoir-faire');
    }

    public function test_jobs_over_limit_stay_allowed(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $npc = $this->sramErudit();
        $jobs = ['Forgeron', 'Mineur', 'Paysan', 'Boulanger', 'Tailleur', 'Alchimiste', 'Pêcheur'];

        foreach ($jobs as $job) {
            $this->actingAs($admin)
                ->patchJson(route('entities.npcs.updateMasteries', $npc), [
                    'action' => 'add_extra',
                    'type' => 'job',
                    'label' => $job,
                ])
                ->assertOk();
        }

        $npc->refresh();
        $this->actingAs($admin)
            ->get(route('entities.npcs.show', $npc))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('npc.data.career_sheet.masteries.job_count', 7)
                ->where('npc.data.career_sheet.masteries.jobs_over_limit', true)
            );
    }

    private function sramErudit(): Npc
    {
        Language::factory()->create(['name' => 'Commun']);
        $argot = Language::factory()->create(['name' => 'Argot des brigandins']);
        Language::factory()->create(['name' => 'Brakmarien']);
        Language::factory()->create(['name' => 'Eliotropien']);
        $breed = Breed::factory()->create(['name' => 'Sram']);
        $breed->languages()->attach($argot->id, ['sort_order' => 0]);
        $specialization = Specialization::factory()->create(['name' => 'Érudit', 'state' => 'playable']);
        $npc = Npc::factory()->create([
            'breed_id' => $breed->id,
            'specialization_id' => $specialization->id,
            'state' => Npc::STATE_DRAFT,
        ]);
        $npc->creature?->update(['level' => '4']);
        $career = NpcCareer::empty()->toArray();
        $career['levels']['3'] = ['style' => 'arcaniste'];
        $npc->career = $career;
        $npc->save();
        app(NpcCareerApplier::class)->apply($npc->fresh(['creature', 'breed.capabilities', 'breed.languages', 'specialization']));

        return $npc->fresh(['creature', 'breed.languages', 'languages']);
    }
}
