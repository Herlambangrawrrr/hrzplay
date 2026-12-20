<?php

namespace App\Http\Controllers;

class GameController extends Controller
{
    private function games(): array
    {
        return [
            [
                'name' => 'Mobile Legends',
                'slug' => 'mobile-legends',
                'category' => 'Mobile Games',
                'type' => 'MOBA',
                'initial' => 'ML',
                'tone' => 'blue',
                'description' => 'Top up Diamond Mobile Legends untuk memenuhi kebutuhan gaming kamu.',
                'status' => 'coming_soon',
                'demo_enabled' => true,
                'id_type' => 'User ID dan Zone ID',
                'fields' => [
                    ['name' => 'user_id', 'label' => 'User ID', 'placeholder' => 'Masukkan User ID'],
                    ['name' => 'zone_id', 'label' => 'Zone ID', 'placeholder' => 'Masukkan Zone ID'],
                ],
                'packages' => [
                    ['id' => 1, 'name' => '86 Diamonds', 'detail' => '86 Diamonds', 'price' => 20000],
                    ['id' => 2, 'name' => '172 Diamonds', 'detail' => '172 Diamonds', 'price' => 39000],
                    ['id' => 3, 'name' => '257 Diamonds', 'detail' => '257 Diamonds', 'price' => 58000],
                    ['id' => 4, 'name' => '344 Diamonds', 'detail' => '344 Diamonds', 'price' => 77000],
                    ['id' => 5, 'name' => '429 Diamonds', 'detail' => '429 Diamonds', 'price' => 96000],
                    ['id' => 6, 'name' => '514 Diamonds', 'detail' => '514 Diamonds', 'price' => 115000],
                ],
            ],
            [
                'name' => 'Free Fire',
                'slug' => 'free-fire',
                'category' => 'Mobile Games',
                'type' => 'Battle Royale',
                'initial' => 'FF',
                'tone' => 'orange',
                'description' => 'Temukan pilihan top up Diamond Free Fire.',
                'status' => 'coming_soon',
                'id_type' => 'Player ID',
                'fields' => [
                    ['name' => 'player_id', 'label' => 'Player ID', 'placeholder' => 'Masukkan Player ID'],
                ],
                'packages' => [],
            ],
            [
                'name' => 'PUBG Mobile',
                'slug' => 'pubg-mobile',
                'category' => 'Mobile Games',
                'type' => 'Battle Royale',
                'initial' => 'PUBG',
                'tone' => 'gold',
                'description' => 'Penuhi kebutuhan UC PUBG Mobile kamu.',
                'status' => 'coming_soon',
                'id_type' => 'Character ID',
                'fields' => [
                    ['name' => 'character_id', 'label' => 'Character ID', 'placeholder' => 'Masukkan Character ID'],
                ],
                'packages' => [],
            ],
            [
                'name' => 'Genshin Impact',
                'slug' => 'genshin-impact',
                'category' => 'Mobile Games',
                'type' => 'Open World RPG',
                'initial' => 'GI',
                'tone' => 'violet',
                'description' => 'Jelajahi pilihan Genesis Crystal Genshin Impact.',
                'status' => 'coming_soon',
                'id_type' => 'UID dan Server',
                'fields' => [],
                'packages' => [],
            ],
            [
                'name' => 'Honor of Kings',
                'slug' => 'honor-of-kings',
                'category' => 'Mobile Games',
                'type' => 'MOBA',
                'initial' => 'HOK',
                'tone' => 'red',
                'description' => 'Temukan kebutuhan token Honor of Kings.',
                'status' => 'coming_soon',
                'id_type' => 'Player ID',
                'fields' => [],
                'packages' => [],
            ],
            [
                'name' => 'Valorant',
                'slug' => 'valorant',
                'category' => 'PC Games',
                'type' => 'Tactical FPS',
                'initial' => 'V',
                'tone' => 'pink',
                'description' => 'Pilihan produk digital untuk Valorant.',
                'status' => 'coming_soon',
                'id_type' => 'Riot ID',
                'fields' => [],
                'packages' => [],
            ],
            [
                'name' => 'Roblox',
                'slug' => 'roblox',
                'category' => 'Mobile Games',
                'type' => 'Online Platform',
                'initial' => 'R',
                'tone' => 'light',
                'description' => 'Temukan pilihan produk digital Roblox.',
                'status' => 'coming_soon',
                'id_type' => 'Username',
                'fields' => [],
                'packages' => [],
            ],
            [
                'name' => 'Call of Duty Mobile',
                'slug' => 'call-of-duty-mobile',
                'category' => 'Mobile Games',
                'type' => 'FPS',
                'initial' => 'COD',
                'tone' => 'green',
                'description' => 'Penuhi kebutuhan CP Call of Duty Mobile.',
                'status' => 'coming_soon',
                'id_type' => 'Player ID',
                'fields' => [],
                'packages' => [],
            ],
        ];
    }

    public function index()
    {
        $games = $this->games();

        $categories = collect($games)
            ->pluck('category')
            ->unique()
            ->values();

        return view('games.index', compact('games', 'categories'));
    }

    public function show(string $slug)
    {
        $game = collect($this->games())
            ->firstWhere('slug', $slug);

        abort_if(!$game, 404);

        return view('games.show', compact('game'));
    }
}