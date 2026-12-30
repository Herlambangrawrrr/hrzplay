<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class GameController extends Controller
{
    /**
     * Menampilkan katalog game dengan pencarian dan filter kategori.
     */
    public function index(Request $request)
    {
        // Pastikan parameter pencarian berupa teks, bukan array atau tipe lain.
        $search = $request->query('search');
        $search = is_string($search) ? trim($search) : '';

        $selectedCategory = $request->query('category');
        $selectedCategory = is_string($selectedCategory)
            ? trim($selectedCategory)
            : '';

        $query = Game::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name');

        // Kolom pencarian mencari nama game dan slug.
        // Kategori ditangani lewat filter kategori terpisah di katalog.
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $keyword = '%' . $search . '%';

                $builder->where('name', 'like', $keyword)
                    ->orWhere('slug', 'like', $keyword);
            });
        }

        // Filter kategori tetap dapat digabung dengan pencarian.
        if ($selectedCategory !== '') {
            $query->where('category', $selectedCategory);
        }

        $games = $query->get();

        // Hanya tampilkan kategori yang memiliki game aktif.
        $categories = Game::query()
            ->where('is_active', true)
            ->whereNotNull('category')
            ->where('category', '<>', '')
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('games.index', compact(
            'games',
            'categories',
            'search',
            'selectedCategory'
        ));
    }

    /**
     * Menampilkan halaman top-up untuk game yang dipilih.
     */
    /**
 * Menampilkan halaman top-up untuk game yang dipilih.
 */
public function show(string $slug)
{
    // Periksa ketersediaan layanan berdasarkan konfigurasi.
    $available = filter_var(
        config('games.availability.' . $slug, false),
        FILTER_VALIDATE_BOOLEAN
    );

    // Cegah akses langsung ke layanan yang belum tersedia.
    if (!$available) {
        return redirect()
            ->route('games.index')
            ->with('warning', 'Layanan game ini belum tersedia.');
    }

    $game = Game::query()
        ->where('slug', $slug)
        ->where('is_active', true)
        ->with([
            'products' => function ($query) {
                $query->where('is_active', true)
                    ->orderBy('sort_order');
            },
        ])
        ->firstOrFail();

    $savedAccounts = app(\App\Services\StorefrontSavedAccounts::class)->forGame(request(), $game);
    return response()->view('games.show', compact('game', 'savedAccounts'))->header('Cache-Control', 'private, no-store');
}
}
