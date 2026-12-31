<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class HrzBrowseLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_support_and_faq_are_rendered_in_selected_language(): void
    {
        foreach (['id' => ['Butuh Bantuan?', 'Apakah saya perlu login?'], 'en' => ['Need help?', 'Do I need to sign in?']] as $locale => $labels) {
            $this->withUnencryptedCookie('hrz_locale', $locale)->get('/')
                ->assertOk()->assertSee('<main id="homepage" class="hp" lang="'.$locale.'">', false)
                ->assertSee('<h2 id="hpCareTitle">'.$labels[0].'</h2>', false)
                ->assertSee('<span>'.$labels[1].'</span>', false);
        }
    }

    public function test_catalog_and_translation_keys(): void
    {
        $this->assertSame(array_keys(require lang_path('id/browse.php')), array_keys(require lang_path('en/browse.php')));
        foreach (['id' => 'Katalog masih kosong', 'en' => 'The catalog is empty'] as $locale => $label) {
            $this->withUnencryptedCookie('hrz_locale', $locale)->get(route('games.index'))
                ->assertOk()->assertSee('<main class="cg" id="hrzCatalog" lang="'.$locale.'">', false)
                ->assertSee('<h2>'.$label.'</h2>', false);
        }
    }
}
