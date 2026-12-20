<?php

declare(strict_types=1);

namespace Tests\Unit\Cms;

use PHPUnit\Framework\TestCase;

/**
 * Garde-fous des canons publiés dans L’Essentiel (seed `essential-pages.php`).
 * Lit le fichier PHP : pas de base, pas de bootstrap Laravel.
 */
final class EssentialPagesCanonTest extends TestCase
{
    /** @var array<string, array<string, mixed>> */
    private array $pages;

    protected function setUp(): void
    {
        parent::setUp();
        $path = dirname(__DIR__, 3).'/database/seeders/data/essential-pages.php';
        $this->pages = require $path;
    }

    public function test_publishes_nine_essentiel_pages(): void
    {
        $this->assertCount(9, $this->pages);
        $this->assertArrayHasKey('bien-demarrer', $this->pages);
        $this->assertArrayHasKey('differences-dd', $this->pages);
        $this->assertArrayHasKey('creation', $this->pages);
        $this->assertArrayHasKey('combat', $this->pages);
        $this->assertArrayHasKey('sante-etats', $this->pages);
        $this->assertSame(15, $this->pages['differences-dd']['menu_order']);
        $this->assertSame('essentiels-differences-dd', $this->pages['differences-dd']['slug']);
    }

    public function test_creation_uses_fixed_levels_and_level_one_cap(): void
    {
        $html = $this->flattenHtml($this->pages['creation']);

        $this->assertStringContainsString('<strong>4, 10, 16</strong>', $html);
        $this->assertStringContainsString('<strong>2 points ou 1 trait</strong>', $html);
        $this->assertStringContainsString('<strong>14 + ⌊niv./2⌋</strong>', $html);
        $this->assertStringContainsString('score <strong>14</strong> au niv. 1', $html);
        $this->assertStringContainsString('19 classes', $html);
        $this->assertStringContainsString('11 jouables', $html);
        $this->assertStringNotContainsString('6 jouables', $html);
        $this->assertStringNotContainsString('Force 16', $html);
    }

    public function test_creation_states_new_specialization_tiers(): void
    {
        $html = $this->flattenHtml($this->pages['creation']);

        $this->assertStringContainsString('paliers 1, 3, 6, 9, 12, 15, 20', $html);
        $this->assertStringContainsString('2.4.6', $html);
        $this->assertStringContainsString('Aptitudes au choix aux niv. 1, 6, 9, 15', $html);
        $this->assertStringContainsString('style choisi au niv. 3', $html);
        $this->assertStringContainsString('Rituel', $html);
        $this->assertStringNotContainsString('Aptitudes automatiques aux niv. 3, 9, 15', $html);
    }

    public function test_combat_keeps_single_resolution_table_and_crit_canon(): void
    {
        $combat = $this->flattenHtml($this->pages['combat']);
        $sorts = $this->flattenHtml($this->pages['sorts-aptitudes']);

        $this->assertStringContainsString('dés doublés', $combat);
        $this->assertStringContainsString('19+', $combat);
        $this->assertStringContainsString('2-', $combat);
        $this->assertStringContainsString('1d20 + mod (carac du sort)', $combat);
        $this->assertStringNotContainsString('1d20 + mod (carac du sort)', $sorts);
        $this->assertStringContainsString('Combat — Résoudre', $sorts);
    }

    public function test_health_formula_matches_life_points_creature_seed(): void
    {
        $html = $this->flattenHtml($this->pages['sante-etats']);

        $this->assertStringContainsString('max du dé de vie (d6 à d12 selon la classe)', $html);
        $this->assertStringContainsString('mod. Vitalité × niveau', $html);
        $this->assertStringNotContainsString('Vitalité × 10', $html);
        $this->assertStringNotContainsString('classe + niveau +', $html);
    }

    public function test_dnd_bridge_states_the_play_canons(): void
    {
        $html = $this->flattenHtml($this->pages['differences-dd']);
        $plan = $this->flattenHtml($this->pages['bien-demarrer']);

        $this->assertStringContainsString('essentiels-differences-dd', $plan);
        $this->assertStringContainsString('1 + ⌊niv./4⌋', $html);
        $this->assertStringContainsString('14 + ⌊niv./2⌋', $html);
        $this->assertStringContainsString('orthogonal', $html);
        $this->assertStringContainsString('1 point = une fois tes PA max', $html);
        $this->assertStringContainsString('12 sorts de classe', $html);
        $this->assertStringContainsString('10 + mod. de [[kref:characteristic:vitality_creature|Vitalité]]', $html);
        $this->assertStringNotContainsString('emplacements de sorts de la 5e', $html);
    }

    public function test_mj_bullets_and_world_anchor_are_present(): void
    {
        $start = $this->flattenHtml($this->pages['bien-demarrer']);

        $this->assertStringContainsString('Krosmoz', $start);
        $this->assertStringContainsString('Puces MJ', $this->pages['bien-demarrer']['sections'][1]['title'] ?? '');
        $this->assertStringContainsString('5.1.2', $start);
        $this->assertStringContainsString('−5 / +5', $start);
    }

    public function test_equipment_canon_is_plus_four_per_item(): void
    {
        $html = $this->flattenHtml($this->pages['economie-progression']);

        $this->assertStringContainsString('+4 par objet', $html);
        $this->assertStringContainsString('dont <strong>+2</strong> de forgemagie', $html);
        $this->assertStringContainsString('deux anneaux', $html);
        $this->assertStringNotContainsString('+8 par objet', $html);
        $this->assertStringNotContainsString('8 slots', $html);
    }

    public function test_initiative_and_wakfu_match_the_rules(): void
    {
        $start = $this->flattenHtml($this->pages['bien-demarrer']);
        $combat = $this->flattenHtml($this->pages['combat']);
        $explore = $this->flattenHtml($this->pages['actions-hors-combat']);

        $this->assertStringContainsString("modificateur d'[[kref:characteristic:intelligence_creature|Intelligence]] + bonus d'équipement", $start);
        $this->assertStringContainsString("modificateur d'[[kref:characteristic:intelligence_creature|Intelligence]] + bonus d'équipement", $combat);
        $this->assertStringContainsString('Maîtrise]] + équipement (max +3)', $start);
        $this->assertStringContainsString('10 + mod. [[kref:characteristic:wisdom_creature|Sagesse]] + maîtrise si maîtrisée + équipement + bonus de classe', $explore);
    }

    /**
     * @param  array<string, mixed>  $page
     */
    private function flattenHtml(array $page): string
    {
        $chunks = [(string) ($page['intro_html'] ?? '')];
        foreach ($page['sections'] ?? [] as $section) {
            $chunks[] = (string) ($section['html'] ?? '');
        }

        return implode("\n", $chunks);
    }
}
