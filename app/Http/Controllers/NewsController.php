<?php

namespace App\Http\Controllers;

use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsController extends Controller
{
    private const CATEGORIES = [
        'update-game' => 'Update Game',
        'esports' => 'Esports & Event',
        'tips' => 'Tips Gaming',
        'pengumuman' => 'Pengumuman HRZPLAY',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $category = (string) $request->query('kategori', '');

        if (! array_key_exists($category, self::CATEGORIES)) {
            $category = '';
        }

        $featuredNews = null;
        if ($search === '' && $category === '') {
            $featuredNews = News::published()
                ->with('author')
                ->where('is_featured', true)
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->first();
        }

        $query = News::published()
            ->with('author')
            ->orderByDesc('published_at')
            ->orderByDesc('id');

        if ($featuredNews) {
            $query->where('id', '!=', $featuredNews->id);
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhere('title_en', 'like', "%{$search}%")
                    ->orWhere('excerpt_en', 'like', "%{$search}%")
                    ->orWhere('content_en', 'like', "%{$search}%");
            });
        }

        $news = $query->paginate(9)->withQueryString();

        return view('news.index', [
            'news' => $news,
            'featuredNews' => $featuredNews,
            'categories' => array_map(fn ($key) => __('news.category_'.$key), array_combine(array_keys(self::CATEGORIES), array_keys(self::CATEGORIES))),
            'activeCategory' => $category,
            'search' => $search,
        ]);
    }


public function show(Request $request, News $news): View
{
    // Pastikan artikel sudah diterbitkan dan waktunya sudah tiba.
    abort_unless(
        $news->status === 'published'
            && $news->published_at !== null
            && $news->published_at->lte(now()),
        404
    );

    // Catat satu kunjungan per artikel untuk setiap sesi pengunjung.
    // Kunjungan administrator tidak ikut dihitung.
    if ($request->user()?->role !== 'admin') {
        $sessionKey = 'news_viewed_' . $news->getKey();

        if (! $request->session()->get($sessionKey, false)) {
            // Increment dilakukan langsung di database secara atomik.
            $news->increment('views_count');

            // Tandai artikel sudah pernah dibuka pada sesi ini.
            $request->session()->put($sessionKey, true);
        }
    }

    // Ambil informasi penulis.
    $news->loadMissing('author');

    // Ambil maksimal tiga artikel terkait.
    $relatedNews = News::published()
        ->where('category', $news->category)
        ->where('id', '!=', $news->id)
        ->orderByDesc('published_at')
        ->orderByDesc('id')
        ->limit(3)
        ->get();

    return view('news.show', compact('news', 'relatedNews'));
}

}
