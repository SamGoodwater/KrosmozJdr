<?php

declare(strict_types=1);

namespace Tests\Feature\Seeder;

use App\Models\Entity\Resource;
use App\Services\Seeder\Resource\ApplyPlayableResourceKamasPricing;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

final class EnsureMinimumPlayableResourcePriceTest extends TestCase
{
    protected function tearDown(): void
    {
        $path = base_path(ApplyPlayableResourceKamasPricing::BASELINE_PATH);
        if (File::exists($path)) {
            File::delete($path);
        }
        parent::tearDown();
    }

    public function test_applies_dofus_price_times_level_over_five(): void
    {
        $resource = Resource::factory()->create([
            'state' => Resource::STATE_DRAFT,
            'price' => '100',
            'level' => 10,
            'dofusdb_id' => 'test-price-100',
            'created_by' => null,
        ]);
        Resource::query()->whereKey($resource->id)->update([
            'state' => Resource::STATE_PLAYABLE,
            'price' => '100',
            'level' => 10,
        ]);

        $count = app(ApplyPlayableResourceKamasPricing::class)->apply();

        $this->assertSame(1, $count);
        // 100 × 10 / 5 = 200
        $this->assertSame('200', $resource->fresh()->price);
        // Idempotent grâce aux baselines.
        $this->assertSame(0, app(ApplyPlayableResourceKamasPricing::class)->apply());
        $this->assertSame('200', $resource->fresh()->price);
    }

    public function test_zero_dofus_price_is_treated_as_one_before_formula(): void
    {
        $resource = Resource::factory()->create([
            'state' => Resource::STATE_DRAFT,
            'price' => '0',
            'level' => 5,
            'dofusdb_id' => 'test-price-0',
            'created_by' => null,
        ]);
        Resource::query()->whereKey($resource->id)->update([
            'state' => Resource::STATE_PLAYABLE,
            'price' => '0',
            'level' => 5,
        ]);

        app(ApplyPlayableResourceKamasPricing::class)->apply();

        // max(1,0)=1 → 1 × 5 / 5 = 1
        $this->assertSame('1', $resource->fresh()->price);
    }

    public function test_saving_a_playable_resource_clamps_zero_to_one(): void
    {
        $resource = Resource::factory()->create([
            'state' => Resource::STATE_DRAFT,
            'price' => '0',
            'created_by' => null,
        ]);
        $resource->state = Resource::STATE_PLAYABLE;
        $resource->save();

        $this->assertSame('1', $resource->fresh()->price);
    }
}
