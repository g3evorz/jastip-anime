<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $seller = User::where('email', 'penjual@jastip.test')->first();

        if (! $seller) {
            return;
        }

        $items = [
            [
                'nama_produk' => 'Nendoroid Gojo Satoru',
                'judul_anime' => 'Jujutsu Kaisen',
                'jenis_merch' => 'Nendoroid',
                'harga' => 850000,
                'stok' => 5,
                'deskripsi' => 'Jastip resmi dari Jepang, kondisi MISB.',
            ],
            [
                'nama_produk' => 'Acrylic Stand Frieren',
                'judul_anime' => 'Sousou no Frieren',
                'jenis_merch' => 'Acrylic Stand',
                'harga' => 240000,
                'stok' => 10,
                'deskripsi' => 'Ilustrasi original event Jepang.',
            ],
            [
                'nama_produk' => 'Keychain Bocchi-chan',
                'judul_anime' => 'Bocchi the Rock!',
                'jenis_merch' => 'Keychain',
                'harga' => 115000,
                'stok' => 15,
                'deskripsi' => 'Gantungan kunci akrilik karakter Hitori Goto.',
            ],
        ];

        foreach ($items as $item) {
            Product::updateOrCreate(
                [
                    'seller_id' => $seller->id,
                    'nama_produk' => $item['nama_produk'],
                ],
                [
                    ...$item,
                    'seller_id' => $seller->id,
                ]
            );
        }
    }
}
