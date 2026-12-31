<?php

namespace Tests\Feature;

use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class HrzNewsLocaleTest extends TestCase
{
    use RefreshDatabase;

    private function article(array $extra = []): News
    {
        return News::create(array_merge([
            'title' => 'Berita contoh Indonesia', 'slug' => 'berita-contoh',
            'category' => 'update-game', 'content' => 'Isi artikel contoh dalam bahasa Indonesia.',
            'status' => 'published', 'published_at' => now()->subMinute(),
        ], $extra));
    }

    public function test_translated_article_and_search(): void
    {
        $article = $this->article(['title_en' => 'Example English headline', 'content_en' => 'Example English article content for testing.']);
        $this->withUnencryptedCookie('hrz_locale', 'en')->get(route('news.show', $article->slug))
            ->assertOk()->assertSee('Example English headline')->assertSee('Example English article content for testing.')
            ->assertDontSee('This article is currently available in Indonesian only.');
        $this->get(route('news.index', ['q' => 'English headline']))->assertOk()->assertSee('Example English headline');
        $this->withUnencryptedCookie('hrz_locale', 'id')->get(route('news.show', $article->slug))
            ->assertOk()->assertSee('Berita contoh Indonesia');
    }

    public function test_incomplete_translation_falls_back_as_a_unit(): void
    {
        $article = $this->article(['title_en' => 'Incomplete English headline']);
        $this->withUnencryptedCookie('hrz_locale', 'en')->get(route('news.show', $article->slug))
            ->assertOk()->assertSee('This article is currently available in Indonesian only.')
            ->assertSee('Berita contoh Indonesia')->assertDontSee('Incomplete English headline');
    }
}
