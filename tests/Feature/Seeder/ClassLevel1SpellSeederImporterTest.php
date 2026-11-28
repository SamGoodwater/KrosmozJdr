<?php

declare(strict_types=1);

namespace Tests\Feature\Seeder;

use App\Models\Entity\Breed;
use App\Models\Entity\Spell;
use App\Models\Type\SpellType;
use App\Services\Seeder\Monster\ClassSummonSeederImporter;
use App\Services\Seeder\Spell\ClassLevel1SpellCatalog;
use App\Services\Seeder\Spell\ClassLevel1SpellSeederImporter;
use App\Support\ElementBitmask;
use Database\Seeders\SubEffectSeeder;
use Tests\TestCase;

final class ClassLevel1SpellSeederImporterTest extends TestCase
{
    public function test_imports_iop_level_1_kit_and_is_idempotent(): void
    {
        $this->seed(SubEffectSeeder::class);
        $this->seedSpellTypes();

        $iop = Breed::factory()->create([
            'name' => 'Iop',
            'state' => Breed::STATE_DRAFT,
            'read_level' => 0,
            'write_level' => 3,
            'created_by' => null,
        ]);
        $extra = Spell::factory()->create([
            'name' => 'Colère de Iop',
            'state' => Spell::STATE_DRAFT,
            'read_level' => 0,
            'write_level' => 3,
            'created_by' => null,
        ]);
        $iop->spells()->attach($extra->id, [
            'character_level' => 1,
            'slot_index' => 7,
            'choice_order' => 0,
        ]);

        $catalog = ClassLevel1SpellCatalog::load();
        $importer = app(ClassLevel1SpellSeederImporter::class);
        $first = $importer->import($catalog);

        $this->assertCount(8, $first['created']);
        $this->assertSame([], $first['updated']);
        $this->assertSame([], $first['skipped']);

        $pression = Spell::query()->where('dofusdb_id', '13106')->first();
        $this->assertNotNull($pression);
        $this->assertSame('Pression', $pression->name);
        $this->assertSame(Spell::STATE_PLAYABLE, $pression->state);
        $this->assertFalse($pression->auto_update);
        $this->assertSame('3', $pression->pa);
        $this->assertSame('2', $pression->cast_per_turn);
        $this->assertSame(Spell::RESOLUTION_ATTACK_ROLL, $pression->resolution_mode);
        $this->assertSame('strong', $pression->attack_characteristic_key);
        $this->assertFalse($pression->is_magic);
        $this->assertSame(ElementBitmask::fromSlug('earth'), $pression->element);
        $this->assertSame(Spell::CATEGORY_CLASS, $pression->category);

        $destin = Spell::query()->where('official_id', 'jdr:iop:epee-du-destin')->first();
        $this->assertNotNull($destin);
        $this->assertSame('intel', $destin->attack_characteristic_key);
        $this->assertTrue($destin->po_editable);
        $this->assertSame('2', $destin->po_max);

        $ferveur = Spell::query()->where('official_id', 'jdr:iop:ferveur')->first();
        $this->assertNotNull($ferveur);
        $this->assertSame('Ferveur', $ferveur->name);
        $this->assertSame('3', $ferveur->pa);
        $this->assertSame('chance', $ferveur->attack_characteristic_key);
        $this->assertSame(ElementBitmask::fromSlug('water'), $ferveur->element);

        $bond = Spell::query()->where('dofusdb_id', '15660')->first();
        $this->assertNotNull($bond);
        $this->assertSame(Spell::RESOLUTION_AUTO_SUCCESS, $bond->resolution_mode);
        $this->assertFalse($bond->sight_line);
        $this->assertSame('2', $bond->pa);

        $vindicte = Spell::query()->where('official_id', 'jdr:iop:vindicte')->first();
        $this->assertNotNull($vindicte);
        $this->assertSame(Spell::RESOLUTION_SAVING_THROW, $vindicte->resolution_mode);
        $this->assertStringContainsString('Insoignable', (string) $vindicte->effect);

        $this->assertSame(8, Spell::query()->where('state', Spell::STATE_PLAYABLE)->count());
        $this->assertGreaterThan(0, $pression->effects()->count());
        $this->assertTrue($pression->spellTypes()->where('name', 'Dégâts')->exists());

        $iop->refresh();
        $pressionPivot = $iop->spells()->where('spells.id', $pression->id)->first()?->pivot;
        $this->assertNotNull($pressionPivot);
        $this->assertSame(1, (int) $pressionPivot->character_level);
        $this->assertSame(1, (int) $pressionPivot->slot_index);
        $this->assertSame(3, (int) $pressionPivot->choice_order);

        $vindictePivot = $iop->spells()->where('spells.id', $vindicte->id)->first()?->pivot;
        $this->assertSame(3, (int) $vindictePivot?->slot_index);
        $this->assertSame(0, (int) $vindictePivot?->choice_order);

        $extraPivot = $iop->spells()->where('spells.id', $extra->id)->first()?->pivot;
        $this->assertNotNull($extraPivot);
        $this->assertSame(
            ClassLevel1SpellSeederImporter::EXTRA_CHARACTER_LEVEL,
            (int) $extraPivot->character_level
        );
        $this->assertSame(
            ClassLevel1SpellSeederImporter::EXTRA_SLOT_INDEX,
            (int) $extraPivot->slot_index
        );

        $second = $importer->import($catalog);
        $this->assertSame([], $second['created']);
        $this->assertCount(8, $second['updated']);
        $this->assertSame(8, Spell::query()->where('state', Spell::STATE_PLAYABLE)->count());
        $this->assertSame('3', $pression->fresh()->pa);
    }

    public function test_imports_cra_level_1_kit_and_parks_extra_spells(): void
    {
        $this->seed(SubEffectSeeder::class);
        $this->seedSpellTypes();

        $cra = Breed::factory()->create([
            'name' => 'Crâ',
            'state' => Breed::STATE_DRAFT,
            'read_level' => 0,
            'write_level' => 3,
            'created_by' => null,
        ]);
        $extra = Spell::factory()->create([
            'name' => 'Ancien sort hors kit',
            'state' => Spell::STATE_DRAFT,
            'read_level' => 0,
            'write_level' => 3,
            'created_by' => null,
        ]);
        $cra->spells()->attach($extra->id, [
            'character_level' => 1,
            'slot_index' => 7,
            'choice_order' => 0,
        ]);

        $catalog = ClassLevel1SpellCatalog::load(ClassLevel1SpellCatalog::craPath());
        $importer = app(ClassLevel1SpellSeederImporter::class);
        $first = $importer->import($catalog);

        $this->assertCount(8, $first['created']);
        $this->assertSame([], $first['skipped']);

        $harcelante = Spell::query()->where('official_id', 'jdr:cra:fleche-harcelante')->first();
        $this->assertNotNull($harcelante);
        $this->assertSame('Flèche harcelante', $harcelante->name);
        $this->assertSame(Spell::STATE_PLAYABLE, $harcelante->state);
        $this->assertFalse($harcelante->auto_update);
        $this->assertSame('3', $harcelante->pa);
        $this->assertSame('1', $harcelante->po_min);
        $this->assertSame('7', $harcelante->po_max);
        $this->assertFalse($harcelante->sight_line);
        $this->assertSame('2', $harcelante->cast_per_turn);
        $this->assertSame(Spell::RESOLUTION_ATTACK_ROLL, $harcelante->resolution_mode);
        $this->assertSame('agi', $harcelante->attack_characteristic_key);
        $this->assertSame(ElementBitmask::fromSlug('air'), $harcelante->element);
        $this->assertSame(Spell::CATEGORY_CLASS, $harcelante->category);

        $immobilisation = Spell::query()->where('dofusdb_id', '32436')->first();
        $this->assertSame('Flèche d’immobilisation', $immobilisation?->name);
        $this->assertSame('chance', $immobilisation?->attack_characteristic_key);
        $this->assertSame('1', $immobilisation?->cast_per_target);
        $this->assertSame(ElementBitmask::fromSlug('water'), $immobilisation?->element);

        $evasive = Spell::query()->where('official_id', 'jdr:cra:fleche-evasive')->first();
        $this->assertSame('Flèche évasive', $evasive?->name);
        $this->assertNull($evasive?->attack_characteristic_key);
        $this->assertSame('3', $evasive?->pa);
        $this->assertSame('2', $evasive?->cast_per_target);
        $this->assertNull($evasive?->element);

        $repli = Spell::query()->where('dofusdb_id', '32470')->first();
        $this->assertSame('Tir de repli', $repli?->name);
        $this->assertSame(Spell::RESOLUTION_AUTO_SUCCESS, $repli?->resolution_mode);
        $this->assertSame('2', $repli?->cast_per_turn);
        $this->assertFalse($repli?->is_magic);

        $this->assertSame(8, Spell::query()->where('state', Spell::STATE_PLAYABLE)->count());

        $cra->refresh();
        $harcelantePivot = $cra->spells()->where('spells.id', $harcelante->id)->first()?->pivot;
        $this->assertSame(1, (int) $harcelantePivot?->character_level);
        $this->assertSame(1, (int) $harcelantePivot?->slot_index);
        $this->assertSame(0, (int) $harcelantePivot?->choice_order);

        $repliPivot = $cra->spells()->where('spells.id', $repli->id)->first()?->pivot;
        $this->assertSame(2, (int) $repliPivot?->slot_index);
        $this->assertSame(1, (int) $repliPivot?->choice_order);

        $extraPivot = $cra->spells()->where('spells.id', $extra->id)->first()?->pivot;
        $this->assertSame(
            ClassLevel1SpellSeederImporter::EXTRA_CHARACTER_LEVEL,
            (int) $extraPivot?->character_level
        );
        $this->assertSame(
            ClassLevel1SpellSeederImporter::EXTRA_SLOT_INDEX,
            (int) $extraPivot?->slot_index
        );
    }

    public function test_current_level_1_kits_import_and_park_extra_spells(): void
    {
        $this->seed(SubEffectSeeder::class);
        $this->seedSpellTypes();
        app(ClassSummonSeederImporter::class)->import();

        $paths = [
            ClassLevel1SpellCatalog::eniripsaPath(),
            ClassLevel1SpellCatalog::sramPath(),
            ClassLevel1SpellCatalog::xelorPath(),
            ClassLevel1SpellCatalog::fecaPath(),
            ClassLevel1SpellCatalog::osamodasPath(),
            ClassLevel1SpellCatalog::enutrofPath(),
            ClassLevel1SpellCatalog::sadidaPath(),
            ClassLevel1SpellCatalog::sacrieurPath(),
            ClassLevel1SpellCatalog::pandawaPath(),
            ClassLevel1SpellCatalog::roublardPath(),
            ClassLevel1SpellCatalog::zobalPath(),
            ClassLevel1SpellCatalog::steamerPath(),
            ClassLevel1SpellCatalog::eliotropePath(),
            ClassLevel1SpellCatalog::huppermagePath(),
            ClassLevel1SpellCatalog::ouginakPath(),
            ClassLevel1SpellCatalog::forgelancePath(),
        ];

        foreach ($paths as $path) {
            $catalog = ClassLevel1SpellCatalog::load($path);
            $breedName = $catalog->breedName();
            $breed = Breed::factory()->create([
                'name' => $breedName,
                'state' => Breed::STATE_DRAFT,
                'read_level' => 0,
                'write_level' => 3,
                'created_by' => null,
            ]);
            $extra = Spell::factory()->create([
                'name' => 'Hors kit '.$breedName,
                'state' => Spell::STATE_DRAFT,
                'read_level' => 0,
                'write_level' => 3,
                'created_by' => null,
            ]);
            $breed->spells()->attach($extra->id, [
                'character_level' => 1,
                'slot_index' => 7,
                'choice_order' => 0,
            ]);

            $importer = app(ClassLevel1SpellSeederImporter::class);
            $first = $importer->import($catalog);
            $entries = $catalog->entries();

            $this->assertCount(count($entries), $first['created'], $breedName);
            $this->assertSame([], $first['skipped'], $breedName);

            foreach ($entries as $entry) {
                $spell = Spell::query()->where('official_id', $entry['official_id'])->first();
                $this->assertNotNull($spell, $entry['official_id']);
                $this->assertSame($entry['name'], $spell->name, $breedName);
                $this->assertSame($entry['state'], $spell->state, $entry['name']);
                $pivot = $breed->spells()->where('spells.id', $spell->id)->first()?->pivot;
                $this->assertSame((int) $entry['slot_index'], (int) $pivot?->slot_index, $entry['name']);
                $this->assertSame((int) $entry['character_level'], (int) $pivot?->character_level, $entry['name']);
            }

            $extraPivot = $breed->spells()->where('spells.id', $extra->id)->first()?->pivot;
            $this->assertSame(
                ClassLevel1SpellSeederImporter::EXTRA_CHARACTER_LEVEL,
                (int) $extraPivot?->character_level,
                $breedName
            );

            $second = $importer->import($catalog);
            $this->assertSame([], $second['created'], $breedName);
            $this->assertCount(count($entries), $second['updated'], $breedName);
        }
    }

    public function test_imports_ecaflip_level_1_kit_and_parks_extra_spells(): void
    {
        $this->seed(SubEffectSeeder::class);
        $this->seedSpellTypes();

        $eca = Breed::factory()->create([
            'name' => 'Ecaflip',
            'state' => Breed::STATE_DRAFT,
            'read_level' => 0,
            'write_level' => 3,
            'created_by' => null,
        ]);
        $extra = Spell::factory()->create([
            'name' => 'Roulette',
            'state' => Spell::STATE_DRAFT,
            'read_level' => 0,
            'write_level' => 3,
            'created_by' => null,
        ]);
        $eca->spells()->attach($extra->id, [
            'character_level' => 1,
            'slot_index' => 7,
            'choice_order' => 0,
        ]);

        $catalog = ClassLevel1SpellCatalog::load(ClassLevel1SpellCatalog::ecaflipPath());
        $first = app(ClassLevel1SpellSeederImporter::class)->import($catalog);

        $this->assertCount(8, $first['created']);
        $this->assertSame([], $first['skipped']);

        $reflexes = Spell::query()->where('official_id', 'jdr:ecaflip:reflexes')->first();
        $this->assertSame('Réflexes', $reflexes?->name);
        $this->assertSame('3', $reflexes?->pa);
        $this->assertSame('agi', $reflexes?->attack_characteristic_key);

        $bond = Spell::query()->where('official_id', 'jdr:ecaflip:bond-du-felin')->first();
        $this->assertSame(Spell::RESOLUTION_ATTACK_ROLL, $bond?->resolution_mode);
        $this->assertSame('2', $bond?->pa);

        $eca->refresh();
        $this->assertSame(1, (int) $eca->spells()->where('spells.id', $reflexes->id)->first()?->pivot->slot_index);
        $this->assertSame(
            ClassLevel1SpellSeederImporter::EXTRA_CHARACTER_LEVEL,
            (int) $eca->spells()->where('spells.id', $extra->id)->first()?->pivot->character_level
        );
    }

    public function test_imports_iop_progression_and_places_colere_at_level_12(): void
    {
        $this->seed(SubEffectSeeder::class);
        $this->seedSpellTypes();

        $iop = Breed::factory()->create([
            'name' => 'Iop',
            'state' => Breed::STATE_DRAFT,
            'read_level' => 0,
            'write_level' => 3,
            'created_by' => null,
        ]);
        $extra = Spell::factory()->create([
            'name' => 'Colère de Iop',
            'dofusdb_id' => '15661',
            'state' => Spell::STATE_DRAFT,
            'read_level' => 0,
            'write_level' => 3,
            'created_by' => null,
        ]);
        $iop->spells()->attach($extra->id, [
            'character_level' => 1,
            'slot_index' => 7,
            'choice_order' => 0,
        ]);

        $catalog = ClassLevel1SpellCatalog::load(
            ClassLevel1SpellCatalog::directory().'/iop-progression.json'
        );
        $first = app(ClassLevel1SpellSeederImporter::class)->import($catalog);

        $this->assertCount(23, $first['created']);
        $this->assertCount(1, $first['updated']);

        $colere = Spell::query()->where('dofusdb_id', '15661')->first();
        $this->assertNotNull($colere);
        $this->assertSame('Colère de Iop', $colere->name);
        $this->assertSame(Spell::STATE_PLAYABLE, $colere->state);
        $this->assertSame('5', $colere->pa);
        $this->assertSame('12', $colere->level);
        $this->assertSame(Spell::RESOLUTION_ATTACK_ROLL, $colere->resolution_mode);
        $this->assertSame('3', $colere->number_between_two_cast);

        $iop->refresh();
        $pivot = $iop->spells()->where('spells.id', $colere->id)->first()?->pivot;
        $this->assertSame(12, (int) $pivot?->character_level);
        $this->assertSame(1, (int) $pivot?->slot_index);
        $this->assertSame(3, (int) $pivot?->choice_order);
        $this->assertSame(24, $iop->spells()->count());
    }

    public function test_full_import_keeps_level_1_and_progression_slots_together(): void
    {
        $this->seed(SubEffectSeeder::class);
        $this->seedSpellTypes();

        Breed::factory()->create([
            'name' => 'Iop',
            'state' => Breed::STATE_DRAFT,
            'read_level' => 0,
            'write_level' => 3,
            'created_by' => null,
        ]);

        $result = app(ClassLevel1SpellSeederImporter::class)->import();
        $this->assertNotEmpty($result['skipped']);

        $iop = Breed::query()->where('name', 'Iop')->first();
        $this->assertNotNull($iop);
        $slotted = $iop->spells()
            ->wherePivot('character_level', '>', 0)
            ->get();
        $this->assertCount(32, $slotted);
        $levels = $slotted->pluck('pivot.character_level')->unique()->sort()->values()->all();
        $this->assertSame([1, 2, 4, 5, 6, 7, 8, 10, 11, 12], array_map('intval', $levels));
    }

    public function test_imports_iop_intensification_degrees_on_pression(): void
    {
        $this->seed(SubEffectSeeder::class);
        $this->seedSpellTypes();
        Breed::factory()->create([
            'name' => 'Iop',
            'state' => Breed::STATE_DRAFT,
            'read_level' => 0,
            'write_level' => 3,
            'created_by' => null,
        ]);

        app(ClassLevel1SpellSeederImporter::class)->import(ClassLevel1SpellCatalog::load());

        $pression = Spell::query()->where('dofusdb_id', '13106')->first();
        $this->assertNotNull($pression);
        // Texte libre = commentaire optionnel ; les dés sont dans les sous-effets structurés.
        $this->assertStringNotContainsString('d6', (string) $pression->effect);
        $this->assertStringNotContainsString('Montée', (string) $pression->description);

        $pression->load(['effects.degrees.effectSubEffects', 'degrees.effects']);
        $degrees = $pression->effects->first()?->degrees->sortBy('degree')->values();
        $this->assertNotNull($degrees);
        $this->assertCount(5, $degrees);
        $this->assertSame(1, (int) $degrees[0]->required_creature_level);
        $this->assertSame(5, (int) $degrees[1]->required_creature_level);
        $this->assertSame(10, (int) $degrees[2]->required_creature_level);
        $this->assertSame(15, (int) $degrees[3]->required_creature_level);
        $this->assertSame(20, (int) $degrees[4]->required_creature_level);
        $this->assertSame('3d4+[strong]', $degrees[1]->effectSubEffects->first()?->params['value_formula'] ?? null);
        $this->assertSame('4d10+[strong]', $degrees[4]->effectSubEffects->first()?->params['value_formula'] ?? null);
        $this->assertCount(5, $pression->degrees);
        $this->assertSame('1d6+[strong]', $degrees[0]->effectSubEffects->first()?->params['value_formula'] ?? null);
    }

    private function seedSpellTypes(): void
    {
        foreach (['Dégâts', 'Amélioration', 'Entrave', 'Placement', 'Soin', 'Protection', 'Invocation', 'Tank'] as $name) {
            SpellType::factory()->create([
                'name' => $name,
                'state' => SpellType::STATE_PLAYABLE,
                'read_level' => 0,
                'write_level' => 3,
                'created_by' => null,
                'show_in_catalog' => true,
            ]);
        }
    }

}
