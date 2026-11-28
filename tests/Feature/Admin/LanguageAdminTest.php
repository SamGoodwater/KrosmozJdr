<?php

namespace Tests\Feature\Admin;

use App\Models\Entity\Language;
use Tests\TestCase;

class LanguageAdminTest extends TestCase
{
    public function test_guest_can_list_languages_via_table_api(): void
    {
        Language::factory()->create(['name' => 'Langue publique test']);

        $this->getJson(route('api.tables.languages', ['format' => 'entities', 'limit' => 50]))
            ->assertOk()
            ->assertJsonPath('meta.entityType', 'languages')
            ->assertJsonFragment(['name' => 'Langue publique test']);
    }

    public function test_former_admin_languages_urls_redirect_to_the_library(): void
    {
        $this->get('/admin/content/languages')
            ->assertRedirect('/pages/bibliotheque-language');

        $this->get('/admin/languages')
            ->assertRedirect('/pages/bibliotheque-language');
    }
}
