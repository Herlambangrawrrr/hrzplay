<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
        $status = (string) $request->query('status', '');

        $query = News::query()
            ->with('author')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if (in_array($status, ['draft', 'published'], true)) {
            $query->where('status', $status);
        } else {
            $status = '';
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%");
            });
        }

        $news = $query->paginate(12)->withQueryString();
        $stats = [
            'all' => News::count(),
            'published' => News::where('status', 'published')->count(),
            'draft' => News::where('status', 'draft')->count(),
        ];

        return view('admin.news.index', [
            'news' => $news,
            'stats' => $stats,
            'categories' => self::CATEGORIES,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.news.create', [
            'news' => new News(),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['title']);
        $data['created_by'] = $request->user()->id;
        $data['is_featured'] = $request->boolean('is_featured');
        $data['published_at'] = $this->publicationDateToUtc($data['published_at'] ?? null);

        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('news', 'public');
        }

        News::create($data);

        return redirect()
            ->route('admin.news.index')
            ->with('success', 'Berita berhasil disimpan.');
    }

    public function edit(News $news): View
    {
        return view('admin.news.edit', [
            'news' => $news,
            'categories' => self::CATEGORIES,
        ]);
    }

    public function update(Request $request, News $news): RedirectResponse
    {
        $data = $this->validatedData($request, $news);
        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $news->slug, $news->id);
        $data['is_featured'] = $request->boolean('is_featured');
        $data['published_at'] = $this->publicationDateToUtc($data['published_at'] ?? null);

        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = $news->published_at ?? now();
        }

        if ($request->hasFile('thumbnail')) {
            $newThumbnail = $request->file('thumbnail')->store('news', 'public');
            if ($news->thumbnail) {
                Storage::disk('public')->delete($news->thumbnail);
            }
            $data['thumbnail'] = $newThumbnail;
        }

        $news->update($data);

        return redirect()
            ->route('admin.news.index')
            ->with('success', 'Perubahan berita berhasil disimpan.');
    }

    public function destroy(News $news): RedirectResponse
    {
        if ($news->thumbnail) {
            Storage::disk('public')->delete($news->thumbnail);
        }

        $news->delete();

        return redirect()
            ->route('admin.news.index')
            ->with('success', 'Berita berhasil dihapus.');
    }

    /**
     * The admin datetime-local input is interpreted as Asia/Jakarta (WIB).
     * Store the resulting instant in UTC, matching Laravel's UTC application timezone.
     */
    private function publicationDateToUtc(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Carbon::parse($value, 'Asia/Jakarta')->utc();
    }

    private function validatedData(Request $request, ?News $news = null): array
    {
        $slugRule = Rule::unique('news', 'slug');
        if ($news) {
            $slugRule->ignore($news->id);
        }

        return $request->validate([
            'title_en' => ['nullable', 'string', 'max:180'],
            'excerpt_en' => ['nullable', 'string', 'max:320'],
            'content_en' => ['nullable', 'string', 'min:30'],
            'thumbnail_alt_en' => ['nullable', 'string', 'max:180'],
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', $slugRule],
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'excerpt' => ['nullable', 'string', 'max:320'],
            'content' => ['required', 'string', 'min:30'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:4096'],
            'thumbnail_alt' => ['nullable', 'string', 'max:180'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['sometimes', 'boolean'],
        ]);
    }

    private function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'berita-hrzplay';
        $slug = $base;
        $suffix = 2;

        while (News::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $suffix++;
        }

        return $slug;
    }
}
