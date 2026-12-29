<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\GameProduct;
use Illuminate\Database\Seeder;

class GameSeeder extends Seeder
{
    public function run(): void
    {
        $games = [
            [
                'name' => 'Mobile Legends',
                'slug' => 'mobile-legends',
                'category' => 'Mobile Games',
                'type' => 'MOBA',
                'initial' => 'ML',
                'tone' => 'blue',
                'description' => 'Top up Diamond Mobile Legends untuk memenuhi kebutuhan gaming kamu.',
                'id_type' => 'User ID dan Zone ID',
                'status' => 'available',
                'sort_order' => 1,
            ],
            [
                'name' => 'Free Fire',
                'slug' => 'free-fire',
                'category' => 'Mobile Games',
                'type' => 'Battle Royale',
                'initial' => 'FF',
                'tone' => 'orange',
                'description' => 'Temukan pilihan top up Diamond Free Fire.',
                'id_type' => 'Player ID',
                'status' => 'coming_soon',
                'sort_order' => 2,
            ],
            [
                'name' => 'PUBG Mobile',
                'slug' => 'pubg-mobile',
                'category' => 'Mobile Games',
                'type' => 'Battle Royale',
                'initial' => 'PUBG',
                'tone' => 'gold',
                'description' => 'Penuhi kebutuhan UC PUBG Mobile kamu.',
                'id_type' => 'Character ID',
                'status' => 'coming_soon',
                'sort_order' => 3,
            ],
            [
                'name' => 'Genshin Impact',
                'slug' => 'genshin-impact',
                'category' => 'Mobile Games',
                'type' => 'Open World RPG',
                'initial' => 'GI',
                'tone' => 'violet',
                'description' => 'Jelajahi pilihan Genesis Crystal Genshin Impact.',
                'id_type' => 'UID dan Server',
                'status' => 'coming_soon',
                'sort_order' => 4,
            ],
            [
                'name' => 'Honor of Kings',
                'slug' => 'honor-of-kings',
                'category' => 'Mobile Games',
                'type' => 'MOBA',
                'initial' => 'HOK',
                'tone' => 'red',
                'description' => 'Temukan kebutuhan token Honor of Kings.',
                'id_type' => 'Player ID',
                'status' => 'coming_soon',
                'sort_order' => 5,
            ],
            [
                'name' => 'Valorant',
                'slug' => 'valorant',
                'category' => 'PC Games',
                'type' => 'Tactical FPS',
                'initial' => 'V',
                'tone' => 'pink',
                'description' => 'Pilihan produk digital untuk Valorant.',
                'id_type' => 'Riot ID',
                'status' => 'coming_soon',
                'sort_order' => 6,
            ],
            [
                'name' => 'Roblox',
                'slug' => 'roblox',
                'category' => 'Mobile Games',
                'type' => 'Online Platform',
                'initial' => 'R',
                'tone' => 'light',
                'description' => 'Temukan pilihan produk digital Roblox.',
                'id_type' => 'Username',
                'status' => 'coming_soon',
                'sort_order' => 7,
            ],
            [
                'name' => 'Call of Duty Mobile',
                'slug' => 'call-of-duty-mobile',
                'category' => 'Mobile Games',
                'type' => 'FPS',
                'initial' => 'COD',
                'tone' => 'green',
                'description' => 'Penuhi kebutuhan CP Call of Duty Mobile.',
                'id_type' => 'Player ID',
                'status' => 'coming_soon',
                'sort_order' => 8,
            ],
        ];

        foreach ($games as $data) {
            Game::updateOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, ['is_active' => true])
            );
        }

        $mobileLegends = Game::where('slug', 'mobile-legends')->firstOrFail();

        $products = [
            ['name' => '86 Diamonds', 'amount' => 86, 'unit' => 'Diamonds', 'price' => 20000],
            ['name' => '172 Diamonds', 'amount' => 172, 'unit' => 'Diamonds', 'price' => 39000],
            ['name' => '257 Diamonds', 'amount' => 257, 'unit' => 'Diamonds', 'price' => 58000],
            ['name' => '344 Diamonds', 'amount' => 344, 'unit' => 'Diamonds', 'price' => 77000],
        ];

        foreach ($products as $index => $product) {
            GameProduct::updateOrCreate(
                [
                    'game_id' => $mobileLegends->id,
                    'name' => $product['name'],
                ],
                array_merge($product, [
                    'code' => 'ML-' . $product['amount'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ])
            );
        }
    }
}
