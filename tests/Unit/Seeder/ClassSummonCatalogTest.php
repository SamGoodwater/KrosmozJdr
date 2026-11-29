<?php

declare(strict_types=1);

namespace Tests\Unit\Seeder;

use App\Services\Seeder\Monster\ClassSummonCatalog;
use Tests\TestCase;

final class ClassSummonCatalogTest extends TestCase
{
    public function test_catalog_has_twenty_unique_summons(): void
    {
        $entries = ClassSummonCatalog::load()->entries();
        $keys = array_column($entries, 'key');
        $officialIds = array_column($entries, 'official_id');

        $this->assertCount(36, $entries);
        $this->assertCount(36, array_unique($keys));
        $this->assertCount(36, array_unique($officialIds));
        $this->assertContains('tofu', $keys);
        $this->assertContains('steamer-harponneuse', $keys);
        $this->assertContains('poupee-sadida', $keys);
        $this->assertSame('jdr:summon:tofu', $entries[0]['official_id']);
        $this->assertSame('jdr:summon:tofu:action', $entries[0]['action_official_id']);
        $this->assertSame('frapper', $entries[0]['action']['kind']);
        $this->assertSame('1d4', $entries[0]['action']['value']);
        $this->assertSame('https://api.dofusdb.fr/img/monsters/9.png', $entries[0]['image'] ?? null);
        $this->assertNotEmpty($entries[0]['traits'] ?? []);
        $this->assertIsArray($entries[0]['conditions'] ?? null);
        foreach ($entries as $entry) {
            $this->assertIsArray($entry['traits'] ?? null, $entry['key'].' sans traits');
            $this->assertGreaterThanOrEqual(1, count($entry['traits']), $entry['key'].' : au moins 1 trait');
            $this->assertLessThanOrEqual(3, count($entry['traits']), $entry['key'].' : au plus 3 traits');
            $this->assertIsArray($entry['conditions'] ?? null, $entry['key'].' sans conditions');
        }
        $byKey = array_column($entries, null, 'key');
        $this->assertContains('Indéplaçable', $byKey['steamer-gardienne']['conditions']);
        $this->assertContains('Invisible', $byKey['sram-double']['conditions']);
        $this->assertContains('Enraciné', $byKey['sadida-arbre']['conditions']);
        $this->assertSame([], $byKey['tofu']['conditions']);
    }

    public function test_healers_use_soigner(): void
    {
        $byKey = [];
        foreach (ClassSummonCatalog::load()->entries() as $entry) {
            $byKey[$entry['key']] = $entry;
        }

        $this->assertSame('soigner', $byKey['steamer-gardienne']['action']['kind']);
        $this->assertSame('soigner', $byKey['sadida-la-gonflable']['action']['kind']);
        $this->assertSame('1d4', $byKey['steamer-gardienne']['action']['value']);
        $this->assertSame('1d4', $byKey['osamodas-bouftou']['action']['value']);
        $this->assertSame('2d4', $byKey['osamodas-sulfenix']['action']['value']);
    }
}
