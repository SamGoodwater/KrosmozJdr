<?php

declare(strict_types=1);

namespace Tests\Feature\Entity;

use App\Models\Entity\Breed;
use App\Models\User;
use App\Policies\Entity\BreedPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Classe : lecture via matrice BaseEntityPolicy, mutations admin-only.
 */
final class BreedPolicyAlignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_playable_breed_but_not_draft(): void
    {
        $playable = Breed::factory()->create([
            'state' => Breed::STATE_PLAYABLE,
            'read_level' => User::ROLE_GUEST,
        ]);
        $draft = Breed::factory()->create([
            'state' => Breed::STATE_DRAFT,
            'read_level' => User::ROLE_GUEST,
        ]);

        $visibleIds = Breed::query()->visibleToUser(null)->pluck('id')->all();

        $this->assertContains($playable->id, $visibleIds);
        $this->assertNotContains($draft->id, $visibleIds);
    }

    public function test_only_admin_may_update_breed(): void
    {
        $policy = new BreedPolicy;
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $breed = Breed::factory()->create([
            'state' => Breed::STATE_PLAYABLE,
            'created_by' => $gm->id,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);

        $this->assertFalse($policy->update($gm, $breed));
        $this->assertTrue($policy->update($admin, $breed));
        $this->assertFalse($policy->create($gm));
        $this->assertTrue($policy->create($admin));
    }
}
