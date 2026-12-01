<?php

declare(strict_types=1);

namespace Tests\Unit\Seeder;

use App\Services\Seeder\Breed\ClassBreedCatalog;
use App\Services\Seeder\Capability\ClassPassiveCatalog;
use Tests\TestCase;

final class ClassPassiveCatalogTest extends TestCase
{
    public function test_catalog_has_one_passive_per_base_class_in_order(): void
    {
        $entries = ClassPassiveCatalog::load()->entries();
        $breeds = array_column($entries, 'breed');
        $names = array_column($entries, 'name');

        $this->assertSame(ClassBreedCatalog::BASE_CLASS_NAMES, $breeds);
        $this->assertCount(19, $names);
        $this->assertCount(19, array_unique($names));
        $this->assertContains('Tête brûlée', $names);
        $this->assertContains('Contraste', $names);
    }

    public function test_validated_classes_have_capabilities_at_levels_3_9_14(): void
    {
        $byBreed = array_column(ClassPassiveCatalog::load()->entries(), null, 'breed');

        foreach (['Crâ', 'Iop', 'Ecaflip'] as $breed) {
            $levels = array_column($byBreed[$breed]['capabilities'], 'level');
            $this->assertSame([3, 9, 14], $levels, $breed);
        }
        $this->assertSame('Fureur', $byBreed['Iop']['capabilities'][0]['name']);
        $this->assertSame('La pièce', $byBreed['Ecaflip']['capabilities'][0]['previous_name']);
    }

    public function test_level_scaling_passives_expose_structured_degrees(): void
    {
        $byName = array_column(ClassPassiveCatalog::load()->entries(), null, 'name');

        $this->assertCount(6, $byName['Glyphes']['degrees'] ?? []);
        $this->assertSame(4, $byName['Glyphes']['degrees'][0]['required_level']);
        $this->assertSame(17, $byName['Glyphes']['degrees'][5]['required_level']);
        $this->assertStringNotContainsString('Montée', $byName['Glyphes']['effect']);

        $this->assertSame(10, $byName['Jardin']['degrees'][0]['required_level']);
        $this->assertSame(10, $byName['Sang du Sacrieur']['degrees'][0]['required_level']);
        $this->assertSame(8, $byName['Masque']['degrees'][0]['required_level']);
        $this->assertSame(11, $byName['Faille']['degrees'][0]['required_level']);
        $this->assertSame(11, $byName['Contraste']['degrees'][0]['required_level']);
        $this->assertSame(11, $byName['Proie']['degrees'][0]['required_level']);
        $this->assertSame([7, 11], array_column($byName['Estoc']['degrees'] ?? [], 'required_level'));

        $this->assertNull($byName['Troupeau']['degrees']);
        $this->assertNull($byName['Tourelle']['degrees']);
        $this->assertNull($byName['Mèche']['degrees']);
        $this->assertNull($byName['La pelle']['degrees']);
    }
}
