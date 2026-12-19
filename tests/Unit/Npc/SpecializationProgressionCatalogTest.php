<?php

declare(strict_types=1);

namespace Tests\Unit\Npc;

use App\Models\Entity\Specialization;
use App\Support\Npc\Career\SpecializationProgressionCatalog;
use Tests\TestCase;

/**
 * Les fiches jouables exposent un bloc offers à côté du texte.
 */
class SpecializationProgressionCatalogTest extends TestCase
{
    public function test_voleur_level_one_exposes_structured_offers(): void
    {
        SpecializationProgressionCatalog::forgetSheets();
        $sheet = require database_path('seeders/data/playable-specializations/voleur.php');
        $this->assertIsArray($sheet['levels'][1]['offers'] ?? null);
        $this->assertContains('stealth_mastery', $sheet['levels'][1]['offers']['skills']);
        $this->assertContains('crochets', $sheet['levels'][1]['offers']['granted_tools']);
        $this->assertNotSame('', (string) ($sheet['levels'][1]['masteries']['Outils'] ?? ''));

        $specialization = new Specialization(['name' => 'Voleur·euse']);
        $specialization->setRelation('capabilities', collect());
        $specialization->setRelation('aptitudes', collect());
        $menu = (new SpecializationProgressionCatalog)->forSpecialization($specialization);
        $this->assertContains('cape sombre', $menu['levels'][1]['tools']);
        $this->assertSame(6, $menu['levels'][1]['points']);
        $this->assertNotSame('', (string) ($menu['levels'][1]['masteries']['Outils'] ?? ''));
    }

    public function test_erudit_level_one_exposes_two_language_slots(): void
    {
        SpecializationProgressionCatalog::forgetSheets();
        $specialization = new Specialization(['name' => 'Érudit']);
        $specialization->setRelation('capabilities', collect());
        $specialization->setRelation('aptitudes', collect());
        $menu = (new SpecializationProgressionCatalog)->forSpecialization($specialization);

        $this->assertTrue($menu['levels'][1]['languages_open']);
        $this->assertCount(2, $menu['levels'][1]['language_slots']);
        $this->assertSame('', $menu['levels'][1]['language_slots'][0]['restriction']);
    }
}
