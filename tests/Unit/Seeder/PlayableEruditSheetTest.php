<?php

declare(strict_types=1);

namespace Tests\Unit\Seeder;

use Database\Seeders\Entity\DraftSpecializationContentRenderer;
use Tests\TestCase;

final class PlayableEruditSheetTest extends TestCase
{
    public function test_erudit_keeps_its_historical_aptitudes_on_the_bareme(): void
    {
        $spec = require database_path('seeders/data/playable-specializations/erudit.php');

        $this->assertTrue($spec['playable']);
        $this->assertSame('Érudit', $spec['name']);
        $this->assertSame('2.4.6', $spec['envelope']);
        $this->assertSame([1, 3, 6, 9, 12, 15, 20], array_keys($spec['levels']));

        $levelOf = [];
        foreach ($spec['levels'] as $level => $data) {
            foreach ($data['aptitudes'] ?? [] as $aptitude) {
                $levelOf[$aptitude['name']] = (int) $level;
            }
        }

        $this->assertSame(6, $levelOf['Politicien'] ?? null);
        $this->assertSame(9, $levelOf['Mémoire des formules'] ?? null);
        $this->assertSame(15, $levelOf['Expertise en Wakfu'] ?? null);

        $imposed = array_values(array_filter(
            $spec['levels'][1]['capacities'],
            static fn (array $cap): bool => ($cap['type'] ?? '') === 'garantie'
        ));
        $this->assertSame('Identification', $imposed[0]['name'] ?? null);
    }

    public function test_renderer_omits_draft_banner_for_playable_erudit(): void
    {
        $spec = require database_path('seeders/data/playable-specializations/erudit.php');
        $html = implode('', array_column((new DraftSpecializationContentRenderer)->sections($spec), 'content'));

        $this->assertStringNotContainsString('Brouillon', $html);
        $this->assertStringContainsString('Comment lire un niveau', $html);
        $this->assertStringContainsString('jamais</strong> de points de caractéristique', $html);
        $this->assertStringContainsString('Capacités — choisis-en 2', $html);
        $this->assertStringContainsString('Aptitudes — choisis-en 1', $html);
        $this->assertStringContainsString('[[kref:entity:capabilities:Identification|Identification]] <em>(imposée)</em>', $html);
        $this->assertStringContainsString('[[kref:entity:aptitudes:Politicien|Politicien]]', $html);
        $this->assertStringContainsString('[[kref:characteristic:intelligence_creature|Intelligence]]', $html);
        $this->assertStringContainsString('[[kref:characteristic:arcana_creature|Arcanes]]', $html);
        $this->assertStringNotContainsString('emplacement libre', $html);
        $this->assertStringNotContainsString('choix entre X et Y', $html);
    }
}
