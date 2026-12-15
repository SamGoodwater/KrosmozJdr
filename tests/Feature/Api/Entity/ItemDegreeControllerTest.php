<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Entity;

use App\Models\Entity\Item;
use App\Models\SpellDegree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ItemDegreeControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function admin_can_create_degree_on_item(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create(['created_by' => $admin->id]);

        $response = $this->actingAs($admin)->postJson("/api/items/{$item->id}/degrees", [
            'required_level' => 1,
            'pa' => '2',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('spell_degrees', [
            'degreeable_type' => 'item',
            'degreeable_id' => $item->id,
            'required_level' => 1,
        ]);
        $degree = SpellDegree::query()->where('degreeable_id', $item->id)->first();
        $this->assertNotNull($degree);
        $this->assertTrue((bool) $degree->pa_from_wakfu_reserve);
        $this->assertTrue($degree->belongsToDegreeable($item));
        $this->assertCount(1, $item->fresh()->degrees);
        $this->assertNotEmpty($response->json('data.degrees'));
        $this->assertSame($degree->id, $response->json('degree_id'));
    }
}
