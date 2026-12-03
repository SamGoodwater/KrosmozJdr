<?php

declare(strict_types=1);

namespace Tests\Feature\Media;

use App\Http\Middleware\CheckRole;
use App\Models\Entity\Breed;
use App\Models\Entity\Item;
use App\Models\Entity\Monster;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EntityImageUploadControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(CheckRole::class);
        Storage::fake('public');
    }

    public function test_item_image_upload_replaces_media_and_syncs_column(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $item = Item::factory()->create([
            'created_by' => $admin->id,
            'write_level' => User::ROLE_ADMIN,
        ]);
        $original = $item->addMedia(UploadedFile::fake()->image('old.png', 32, 32))
            ->toMediaCollection('images');
        $item->update(['image' => $original->getUrl()]);
        $originalId = $original->id;

        $this->actingAs($admin)
            ->postJson(route('api.entities.upload-image', [
                'entityType' => 'items',
                'id' => $item->id,
            ]), [
                'file' => UploadedFile::fake()->image('new.png', 32, 32),
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $item->refresh();
        $this->assertCount(1, $item->getMedia('images'));
        $this->assertNotSame($originalId, $item->getFirstMedia('images')?->id);
        $this->assertNotEmpty($item->image);
    }

    public function test_svg_upload_is_rejected_for_monster(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $monster = Monster::factory()->create();

        $this->actingAs($admin)
            ->postJson(route('api.entities.upload-image', [
                'entityType' => 'monsters',
                'id' => $monster->id,
            ]), [
                'file' => UploadedFile::fake()->create('xss.svg', 12, 'image/svg+xml'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('file');
    }

    public function test_breed_upload_syncs_image_and_leaves_full_art_column(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $breed = Breed::factory()->create([
            'created_by' => $admin->id,
            'write_level' => User::ROLE_ADMIN,
            'image' => '/storage/images/breeds/iop/portrait.png',
            'image_full_male' => '/storage/images/breeds/iop/full_m.png',
        ]);

        $this->actingAs($admin)
            ->postJson(route('api.entities.upload-image', [
                'entityType' => 'breeds',
                'id' => $breed->id,
            ]), [
                'file' => UploadedFile::fake()->image('full.png', 32, 32),
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $breed->refresh();
        $this->assertNotSame('/storage/images/breeds/iop/portrait.png', $breed->image);
        $this->assertNotEmpty($breed->image);
        $this->assertSame('/storage/images/breeds/iop/full_m.png', $breed->image_full_male);
    }
}
