<?php

declare(strict_types=1);

namespace Tests\Feature\PagesSections;

use App\Enums\SectionType;
use App\Models\Page;
use App\Models\Section;
use App\Models\User;
use App\Services\SectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Settings section : null explicite retire la clé (vider classes / CSS / rangée).
 */
final class SectionSettingsClearTest extends TestCase
{
    use RefreshDatabase;

    public function test_null_setting_removes_existing_key(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $page = Page::factory()->create(['created_by' => $admin->id]);
        $section = Section::factory()->create([
            'page_id' => $page->id,
            'created_by' => $admin->id,
            'template' => SectionType::TEXT->value,
            'settings' => [
                'classes' => 'mt-4',
                'customCss' => '.x{}',
                'layoutRowId' => 'row-a',
                'enableRichReferences' => true,
            ],
        ]);

        SectionService::update($section, [
            'settings' => [
                'classes' => null,
                'customCss' => null,
                'layoutRowId' => null,
            ],
        ], $admin);

        $section->refresh();
        $settings = $section->settings ?? [];

        $this->assertArrayNotHasKey('classes', $settings);
        $this->assertArrayNotHasKey('customCss', $settings);
        $this->assertArrayNotHasKey('layoutRowId', $settings);
        $this->assertTrue($settings['enableRichReferences'] ?? false);
    }
}
