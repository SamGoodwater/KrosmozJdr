<?php

declare(strict_types=1);

namespace Tests\Unit\Npc;

use App\Support\Npc\Career\NpcMasteryOffers;
use PHPUnit\Framework\TestCase;

/**
 * Slots de langues et de métiers tirés du texte d’un palier.
 */
class NpcMasteryOffersTest extends TestCase
{
    public function test_erudit_level_one_opens_two_unrestricted_language_slots(): void
    {
        $slots = NpcMasteryOffers::languageSlots(
            1,
            ['Langues' => 'Tu parles le commun, comme tout le monde. Tu peux apprendre jusqu’à deux autres langues, vivantes ou anciennes.'],
            [],
            true,
        );

        $this->assertCount(2, $slots);
        $this->assertFalse($slots[0]['imposed']);
        $this->assertSame('', $slots[0]['restriction']);
        $this->assertSame([], $slots[0]['names']);
    }

    public function test_named_imposed_language_has_no_choice(): void
    {
        $slots = NpcMasteryOffers::languageSlots(
            6,
            [],
            ['archiviste' => ['Langue' => 'Tu parles le sylvestre.']],
            false,
        );

        $this->assertCount(1, $slots);
        $this->assertTrue($slots[0]['imposed']);
        $this->assertSame(['Sylvestre'], $slots[0]['names']);
    }

    public function test_ancienne_restriction_filters_choices(): void
    {
        $choices = NpcMasteryOffers::languageChoices(
            [
                ['id' => 1, 'name' => 'Commun'],
                ['id' => 5, 'name' => 'Eliotropien'],
                ['id' => 8, 'name' => 'Amaknien'],
            ],
            ['names' => [], 'restriction' => 'ancienne'],
            [],
        );

        $this->assertSame(['Eliotropien'], array_column($choices, 'name'));
    }

    public function test_job_slot_keeps_named_pool(): void
    {
        $slots = NpcMasteryOffers::jobSlots(
            ['Points' => 'Un métier savant (Alchimiste ou Calligraphe), à 2 points.'],
            [],
            true,
            [],
            [],
        );

        $this->assertCount(1, $slots);
        $this->assertContains('Alchimiste', $slots[0]['names']);
        $this->assertContains('Calligraphe', $slots[0]['names']);
        $this->assertFalse($slots[0]['imposed']);
    }
}
