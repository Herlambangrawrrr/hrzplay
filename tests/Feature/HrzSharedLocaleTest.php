<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class HrzSharedLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_translation_keys_match(): void
    {
        $this->assertSame(array_keys(require lang_path('id/shared.php')), array_keys(require lang_path('en/shared.php')));
    }

    public function test_footer_and_sidebar_render_in_selected_language(): void
    {
        foreach (['id' => ['Game Populer', 'Pusat Bantuan', 'Menu utama'], 'en' => ['Popular games', 'Help center', 'Main menu']] as $locale => $labels) {
            $response = $this->withUnencryptedCookie('hrz_locale', $locale)->get('/');
            $response->assertOk()->assertSee('<html lang="'.$locale.'">', false)
                ->assertSee('<h2 id="hfpGames">'.$labels[0].'</h2>', false)
                ->assertSee('<h2 id="hfpHelp">'.$labels[1].'</h2>', false)
                ->assertSee('aria-label="'.$labels[2].'"', false);
        }
    }
}
