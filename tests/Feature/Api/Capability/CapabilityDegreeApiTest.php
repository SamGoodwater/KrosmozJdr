<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Capability;

use App\Models\CapabilityDegree;
use App\Models\Entity\Capability;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CapabilityDegreeApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    public function test_game_master_can_sync_degrees(): void
    {
        $admin = User::factory()->createOne(['role' => User::ROLE_ADMIN]);
        $capability = Capability::factory()->create([
            'created_by' => $admin->id,
            'write_level' => 0,
            'level' => '1',
            'pa' => '2',
            'effect' => 'Base',
        ]);

        $response = $this->actingAs($admin)->putJson("/api/capabilities/{$capability->id}/degrees", [
            'degrees' => [
                [
                    'required_level' => 5,
                    'pa' => '3',
                    'note' => 'Niv 5',
                    'effect' => 'Effet 5',
                ],
                [
                    'required_level' => 11,
                    'po' => '8',
                    'note' => 'Niv 11',
                ],
            ],
        ]);

        $response->assertOk();
        $this->assertCount(3, $response->json('data.degrees'));
        $this->assertSame([5, 11], $response->json('data.degree_levels'));
        $this->assertDatabaseCount('capability_degrees', 2);

        $reload = $this->actingAs($admin)->getJson("/api/capabilities/{$capability->id}/degrees");
        $reload->assertOk();
        $this->assertSame('3', $reload->json('data.degrees.1.properties.pa'));
        $this->assertSame('8', $reload->json('data.degrees.2.properties.po'));
    }

    public function test_rejects_level_below_or_equal_base(): void
    {
        $admin = User::factory()->createOne(['role' => User::ROLE_ADMIN]);
        $capability = Capability::factory()->create([
            'created_by' => $admin->id,
            'write_level' => 0,
            'level' => '3',
        ]);

        $response = $this->actingAs($admin)->putJson("/api/capabilities/{$capability->id}/degrees", [
            'degrees' => [
                ['required_level' => 3, 'pa' => '9'],
            ],
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('capability_degrees', 0);
    }

    public function test_guest_cannot_sync(): void
    {
        $capability = Capability::factory()->create(['level' => '1', 'write_level' => 0]);

        $this->putJson("/api/capabilities/{$capability->id}/degrees", [
            'degrees' => [['required_level' => 5]],
        ])->assertUnauthorized();
    }

    public function test_sync_replaces_list(): void
    {
        $admin = User::factory()->createOne(['role' => User::ROLE_ADMIN]);
        $capability = Capability::factory()->create([
            'created_by' => $admin->id,
            'write_level' => 0,
            'level' => '1',
        ]);
        $old = CapabilityDegree::query()->create([
            'capability_id' => $capability->id,
            'position' => 1,
            'required_level' => 5,
            'pa' => '9',
        ]);

        $response = $this->actingAs($admin)->putJson("/api/capabilities/{$capability->id}/degrees", [
            'degrees' => [
                ['required_level' => 9, 'pa' => '4'],
            ],
        ]);
        $response->assertOk();
        $this->assertDatabaseMissing('capability_degrees', ['id' => $old->id]);
        $this->assertDatabaseHas('capability_degrees', [
            'capability_id' => $capability->id,
            'required_level' => 9,
        ]);
    }
}
