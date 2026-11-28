<?php

declare(strict_types=1);

namespace Tests\Unit\Seeder;

use App\Models\Entity\Spell;
use App\Services\Seeder\Spell\ClassLevel1SpellCatalog;
use Tests\TestCase;

final class ClassLevel1SpellCatalogTest extends TestCase
{
    public function test_iop_catalog_has_eight_variants_in_three_slots(): void
    {
        $catalog = ClassLevel1SpellCatalog::load();
        $entries = $this->assertIopStyleLevel1Slots(
            $catalog,
            'Iop',
            ['Intimidation', 'Épée du Destin', 'Ferveur', 'Pression', 'Bond', 'Détermination', 'Vindicte', 'Puissance']
        );
        $this->assertSame(['air', 'fire', 'water', 'earth'], array_column(array_slice($entries, 0, 4), 'element'));
        $this->assertSame([1, 1, 1, 1, 2, 2, 3, 3], array_column($entries, 'slot_index'));
        $this->assertSame('jdr:iop:pression', $entries[3]['official_id']);
        $this->assertSame('3', $entries[3]['pa']);
        $this->assertSame('2', $entries[3]['cast_per_target']);
        $this->assertSame('saving_throw', $entries[6]['resolution_mode']);
        $this->assertSame('sagesse', $entries[6]['save_characteristic_key']);
    }

    public function test_cra_catalog_has_eight_playable_spells_in_three_slots(): void
    {
        $catalog = ClassLevel1SpellCatalog::load(ClassLevel1SpellCatalog::craPath());
        $this->assertSame('Crâ', $catalog->breedName());
        $entries = $catalog->entries();
        $this->assertCount(8, $entries);
        $this->assertSame(
            [
                'Flèche harcelante',
                'Flèche enflammée',
                'Flèche d’immobilisation',
                'Flèche du vagabond',
                'Flèche évasive',
                'Tir de repli',
                'Tir éloigné',
                'Tir perçant',
            ],
            array_column($entries, 'name')
        );
        $this->assertSame('playable', $entries[0]['state']);
        $this->assertSame('jdr:cra:fleche-harcelante', $entries[0]['official_id']);
        $this->assertFalse($entries[0]['sight_line']);
        $this->assertSame('2', $entries[0]['cast_per_turn']);
        $this->assertSame('1', $entries[2]['cast_per_target']);
        $this->assertSame('chance', $entries[2]['attack_characteristic_key']);
        $this->assertNull($entries[4]['attack_characteristic_key']);
        $this->assertSame('3', $entries[4]['pa']);
        $this->assertSame([0, 1, 2, 3], array_column(array_slice($entries, 0, 4), 'choice_order'));
        $this->assertSame(2, $entries[4]['slot_index']);
        $this->assertSame(3, $entries[6]['slot_index']);
    }

    public function test_eniripsa_catalog_has_six_spells_in_three_slots(): void
    {
        $catalog = ClassLevel1SpellCatalog::load(ClassLevel1SpellCatalog::eniripsaPath());
        $this->assertIopStyleLevel1Slots(
            $catalog,
            'Eniripsa',
            ['Murmure', 'Vacarme', 'Mot Vampirique', 'Juron', 'Mot d\'Amitié', 'Mot de Jouvence', 'Mot Déprimant']
        );
    }

    public function test_sram_catalog_has_six_spells_in_three_slots(): void
    {
        $catalog = ClassLevel1SpellCatalog::load(ClassLevel1SpellCatalog::sramPath());
        $this->assertIopStyleLevel1Slots(
            $catalog,
            'Sram',
            ['Arsenic', 'Sournoiserie', 'Cruauté', 'Truanderie', 'Invisibilité', 'Piège d’Immobilisation', 'Peur']
        );
    }

    public function test_xelor_catalog_has_six_spells_in_three_slots(): void
    {
        $catalog = ClassLevel1SpellCatalog::load(ClassLevel1SpellCatalog::xelorPath());
        $this->assertIopStyleLevel1Slots(
            $catalog,
            'Xélor',
            ['Souvenir', 'Perturbation', 'Gelure', 'Frappe de Xélor', 'Téléportation', 'Flou Temporel', 'Conservation', 'Momification']
        );
    }

    public function test_feca_catalog_has_six_spells_in_three_slots(): void
    {
        $catalog = ClassLevel1SpellCatalog::load(ClassLevel1SpellCatalog::fecaPath());
        $this->assertIopStyleLevel1Slots(
            $catalog,
            'Féca',
            ['Silbo', 'Houlette', 'Bulle', 'Retour du Bâton', 'Rempart', 'Excursion', 'Bouclier Féca', 'Renfort']
        );
    }

    public function test_osamodas_catalog_has_six_spells_in_three_slots(): void
    {
        $catalog = ClassLevel1SpellCatalog::load(ClassLevel1SpellCatalog::osamodasPath());
        $this->assertIopStyleLevel1Slots(
            $catalog,
            'Osamodas',
            ['Aéropique', 'Pics du Prespic', 'Bave du Crapaud', 'Crocs du Mulou', 'Invocation', 'Fouet', 'Relais Spirituel']
        );
    }

    public function test_enutrof_catalog_has_six_spells_in_three_slots(): void
    {
        $catalog = ClassLevel1SpellCatalog::load(ClassLevel1SpellCatalog::enutrofPath());
        $this->assertIopStyleLevel1Slots(
            $catalog,
            'Enutrof',
            ['Monnaie Sonnante', 'Roulage de Pelle', 'Lancer de Pièces', 'Lancer de Pelle', 'Maladresse', 'Ruée vers l’Or', 'Clef de Bras', 'Déambulation']
        );
    }

    public function test_sadida_catalog_has_six_spells_in_three_slots(): void
    {
        $catalog = ClassLevel1SpellCatalog::load(ClassLevel1SpellCatalog::sadidaPath());
        $this->assertIopStyleLevel1Slots(
            $catalog,
            'Sadida',
            ['Cigüe', 'Buisson Ardent', 'Larme de Sadida', 'Ronce', 'Arbre', 'Vent Empoisonné', 'Ronce Apaisante']
        );
    }

    public function test_sacrieur_catalog_has_six_spells_in_three_slots(): void
    {
        $catalog = ClassLevel1SpellCatalog::load(ClassLevel1SpellCatalog::sacrieurPath());
        $this->assertIopStyleLevel1Slots(
            $catalog,
            'Sacrieur',
            ['Fulgurance', 'Douleur Cuisante', 'Stase', 'Supplice', 'Attirance', 'Transposition', 'Sacrifice', 'Couronne d\'Épines']
        );
    }

    public function test_pandawa_catalog_has_six_spells_in_three_slots(): void
    {
        $catalog = ClassLevel1SpellCatalog::load(ClassLevel1SpellCatalog::pandawaPath());
        $this->assertIopStyleLevel1Slots(
            $catalog,
            'Pandawa',
            ['Schnaps', 'Souffle Enflammé', 'Ethylo', 'Ribote', 'Karcham', 'Main de Pandawa', 'Épouvante']
        );
    }

    public function test_ecaflip_catalog_has_eight_variants_in_three_slots(): void
    {
        $catalog = ClassLevel1SpellCatalog::load(ClassLevel1SpellCatalog::ecaflipPath());
        $entries = $this->assertIopStyleLevel1Slots(
            $catalog,
            'Ecaflip',
            ['Réflexes', 'Topkaj', 'Yams', 'Pile ou Face', 'Bond du Félin', 'Perception', 'Entrechat', 'Bonne Étoile']
        );
        $this->assertSame(['air', 'fire', 'water', 'earth'], array_column(array_slice($entries, 0, 4), 'element'));
        $this->assertSame([1, 1, 1, 1, 2, 2, 3, 3], array_column($entries, 'slot_index'));
    }

    public function test_added_class_catalogs_have_six_spells_in_three_slots(): void
    {
        $expected = [
            [ClassLevel1SpellCatalog::roublardPath(), 'Roublard', ['Espingole', 'Plombage', 'Recel', 'Oblitération', 'Bombe', 'Botte', 'Entourloupe']],
            [ClassLevel1SpellCatalog::zobalPath(), 'Zobal', ['Picada', 'Brincadeira', 'Distance', 'Parafuso', 'Cavalcade', 'Plastron', 'Masque']],
            [ClassLevel1SpellCatalog::steamerPath(), 'Steamer', ['Torpille', 'Flibuste', 'Longue-vue', 'Amarrage', 'Harponneuse', 'Gardienne', 'Courant', 'Blindage']],
            [ClassLevel1SpellCatalog::eliotropePath(), 'Eliotrope', ['Affront', 'Offense', 'Affliction', 'Commotion', 'Portail', 'Odyssée', 'Cicatrisation']],
            [ClassLevel1SpellCatalog::huppermagePath(), 'Huppermage', ['Bourrasque', 'Lance-flamme', 'Stalagmite', 'Rocher', 'Éther', 'Runification', 'Traversée', 'Bouclier Élémentaire']],
            [ClassLevel1SpellCatalog::ouginakPath(), 'Ouginak', ['Carcasse', 'Charogne', 'Cubitus', 'Molosse', 'Traque', 'Amarok', 'Butin', 'Veille']],
            [ClassLevel1SpellCatalog::forgelancePath(), 'Forgelance', ['Javeline de Myr', 'Estoc Brûlant', 'Lance du Lac', 'Talon d\'Argile', 'Charge Héroïque', 'Phalange', 'Parade', 'Épilogue']],
        ];

        foreach ($expected as [$path, $breed, $names]) {
            $catalog = ClassLevel1SpellCatalog::load($path);
            $entries = $this->assertIopStyleLevel1Slots($catalog, $breed, $names);
            $this->assertSame('3', $entries[0]['pa'], $breed);
            $this->assertSame('3', $entries[2]['pa'], $breed);
        }
    }

    public function test_load_all_finds_all_class_kits(): void
    {
        $catalogs = ClassLevel1SpellCatalog::loadAllInDirectory();
        $this->assertCount(38, $catalogs);

        $breeds = array_values(array_unique(array_map(
            static fn (ClassLevel1SpellCatalog $c): string => $c->breedName(),
            $catalogs
        )));
        sort($breeds);
        $this->assertSame(
            ['Crâ', 'Ecaflip', 'Eliotrope', 'Eniripsa', 'Enutrof', 'Forgelance', 'Féca', 'Huppermage', 'Iop', 'Osamodas', 'Ouginak', 'Pandawa', 'Roublard', 'Sacrieur', 'Sadida', 'Sram', 'Steamer', 'Xélor', 'Zobal'],
            $breeds
        );
    }

    public function test_progression_catalogs_have_one_to_four_variants_on_nine_levels(): void
    {
        $levels = [2, 4, 5, 6, 7, 8, 10, 11, 12];
        $files = glob(ClassLevel1SpellCatalog::directory().'/*-progression.json') ?: [];
        $this->assertCount(19, $files);

        foreach ($files as $file) {
            $catalog = ClassLevel1SpellCatalog::load($file);
            $orders = [];
            foreach ($catalog->entries() as $entry) {
                $orders[$entry['character_level']][] = $entry['choice_order'];
            }
            ksort($orders);
            $this->assertSame($levels, array_keys($orders), $catalog->breedName());
            $bySlot = [];
            foreach ($catalog->entries() as $entry) {
                $bySlot[$entry['character_level'].':'.$entry['slot_index']][] = $entry['choice_order'];
            }
            foreach ($bySlot as $slot => $got) {
                sort($got);
                $this->assertGreaterThanOrEqual(1, count($got), $catalog->breedName().' '.$slot);
                $this->assertLessThanOrEqual(4, count($got), $catalog->breedName().' '.$slot);
                $this->assertSame(range(0, count($got) - 1), $got, $catalog->breedName().' '.$slot);
            }
        }
    }

    /**
     * @param  list<string>  $names
     * @return list<array<string, mixed>>
     */
    private function assertIopStyleLevel1Slots(ClassLevel1SpellCatalog $catalog, string $breed, array $names): array
    {
        $this->assertSame($breed, $catalog->breedName());
        $entries = $catalog->entries();
        $this->assertCount(count($names), $entries, $breed);

        $slots = [];
        foreach ($entries as $entry) {
            $slots[$entry['slot_index']][] = $entry['choice_order'];
        }
        ksort($slots);
        $this->assertSame([1, 2, 3], array_keys($slots), $breed);
        foreach ($slots as $orders) {
            sort($orders);
            $this->assertLessThanOrEqual(4, count($orders), $breed);
            $this->assertSame(range(0, count($orders) - 1), $orders, $breed);
        }
        $this->assertSame($names, array_column($entries, 'name'), $breed);

        return $entries;
    }

    public function test_iop_elemental_spell_uses_the_level_1_ladder(): void
    {
        $catalog = ClassLevel1SpellCatalog::load();
        $pression = $catalog->entries()[3];
        $this->assertSame('Pression', $pression['name']);
        $this->assertCount(4, $pression['intensification']);
        $this->assertSame('I', $pression['intensification'][0]['tier']);
        $this->assertSame(
            [5, 10, 15, 20],
            array_column($pression['intensification'], 'required_creature_level'),
        );
        $this->assertSame('3d4+Force', $pression['intensification'][0]['sub_effects'][0]['params']['value']);
        $this->assertSame('4d10+Force', $pression['intensification'][3]['sub_effects'][0]['params']['value']);

        $progression = ClassLevel1SpellCatalog::load(
            ClassLevel1SpellCatalog::directory().'/iop-progression.json'
        );
        $tempete = null;
        foreach ($progression->entries() as $entry) {
            if ($entry['name'] === 'Tempête de Puissance') {
                $tempete = $entry;
                break;
            }
        }
        $this->assertNotNull($tempete);
        $this->assertSame(7, $tempete['character_level']);
        $this->assertSame([13, 18], array_column($tempete['intensification'], 'required_creature_level'));
        $this->assertSame('2d10+Intelligence', $tempete['intensification'][0]['sub_effects'][0]['params']['value']);
    }

    public function test_cra_elemental_spell_uses_the_level_1_ladder(): void
    {
        $catalog = ClassLevel1SpellCatalog::load(
            ClassLevel1SpellCatalog::directory().'/cra-level-1.json'
        );
        $fleche = $catalog->entries()[0];
        $this->assertSame('Flèche harcelante', $fleche['name']);
        $this->assertSame(
            [5, 10, 15, 20],
            array_column($fleche['intensification'], 'required_creature_level'),
        );
        $this->assertSame('2d4+Agilité', $fleche['intensification'][0]['sub_effects'][0]['params']['value']);
        $this->assertSame('3d8+Agilité', $fleche['intensification'][3]['sub_effects'][0]['params']['value']);
        $this->assertArrayNotHasKey('cast_per_turn', $fleche['intensification'][0]);
        $this->assertArrayNotHasKey('cast_per_turn', $fleche['intensification'][2]);
    }

    public function test_unknown_resolution_mode_is_rejected(): void
    {
        $catalog = new ClassLevel1SpellCatalog([
            'breed' => 'Ecaflip',
            'entries' => [['key' => 'trefle', 'name' => 'Trèfle', 'resolution_mode' => 'automatic']],
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('automatic');
        $catalog->entries();
    }

    public function test_all_class_catalogs_use_known_resolution_modes(): void
    {
        foreach (ClassLevel1SpellCatalog::loadAllInDirectory() as $catalog) {
            foreach ($catalog->entries() as $entry) {
                $this->assertContains($entry['resolution_mode'], Spell::RESOLUTION_MODES, $entry['name']);
            }
        }
    }
}
