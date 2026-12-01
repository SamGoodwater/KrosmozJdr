<?php

declare(strict_types=1);

namespace Tests\Feature\PagesSections;

use App\Enums\SectionType;
use App\Models\Page;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CMS : read_level / write_level réservés aux admins (SEC-07).
 */
final class CmsAccessLevelMutationTest extends TestCase
{
    use RefreshDatabase;

    public function test_game_master_cannot_raise_page_access_levels(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $page = Page::factory()->create([
            'created_by' => $gm->id,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
            'state' => Page::STATE_DRAFT,
        ]);

        $response = $this->actingAs($gm)
            ->from(route('pages.edit', $page))
            ->patch(route('pages.update', $page), [
                'title' => $page->title,
                'slug' => $page->slug,
                'read_level' => User::ROLE_SUPER_ADMIN,
                'write_level' => User::ROLE_SUPER_ADMIN,
                'in_menu' => $page->in_menu,
                'state' => $page->state,
                'menu_order' => $page->menu_order,
            ]);

        $response->assertRedirect();
        $page->refresh();
        $this->assertSame(User::ROLE_GUEST, (int) $page->read_level);
        $this->assertSame(User::ROLE_GAME_MASTER, (int) $page->write_level);
    }

    public function test_admin_can_update_page_access_levels(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $page = Page::factory()->create([
            'created_by' => $admin->id,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
            'state' => Page::STATE_DRAFT,
        ]);

        $response = $this->actingAs($admin)
            ->from(route('pages.edit', $page))
            ->patch(route('pages.update', $page), [
                'title' => $page->title,
                'slug' => $page->slug,
                'read_level' => User::ROLE_PLAYER,
                'write_level' => User::ROLE_ADMIN,
                'in_menu' => $page->in_menu,
                'state' => $page->state,
                'menu_order' => $page->menu_order,
            ]);

        $response->assertRedirect();
        $page->refresh();
        $this->assertSame(User::ROLE_PLAYER, (int) $page->read_level);
        $this->assertSame(User::ROLE_ADMIN, (int) $page->write_level);
    }

    public function test_game_master_cannot_raise_section_access_levels(): void
    {
        $gm = User::factory()->create(['role' => User::ROLE_GAME_MASTER]);
        $page = Page::factory()->create([
            'created_by' => $gm->id,
            'write_level' => User::ROLE_GAME_MASTER,
        ]);
        $section = Section::factory()->create([
            'page_id' => $page->id,
            'created_by' => $gm->id,
            'template' => SectionType::TEXT->value,
            'read_level' => User::ROLE_GUEST,
            'write_level' => User::ROLE_GAME_MASTER,
            'settings' => [],
            'data' => ['content' => '<p>ok</p>'],
        ]);

        $response = $this->actingAs($gm)->patch(route('sections.update', $section->id), [
            'title' => 'Section MJ',
            'read_level' => User::ROLE_SUPER_ADMIN,
            'write_level' => User::ROLE_SUPER_ADMIN,
        ]);

        $response->assertRedirect();
        $section->refresh();
        $this->assertSame('Section MJ', $section->title);
        $this->assertSame(User::ROLE_GUEST, (int) $section->read_level);
        $this->assertSame(User::ROLE_GAME_MASTER, (int) $section->write_level);
    }
}
