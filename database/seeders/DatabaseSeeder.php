<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun awal. GANTI password ini sebelum web dipakai sungguhan.
        // firstOrCreate: password yang sudah diganti lewat menu Akun tidak ditimpa saat seeder dijalankan ulang.
        User::unguarded(function () {
            User::firstOrCreate(
                ['email' => 'owner@panstore.test'],
                [
                    'name' => 'Owner Pan Store',
                    'password' => Hash::make('owner12345'),
                    'role' => 'owner',
                    'is_active' => true,
                ]
            );

            User::firstOrCreate(
                ['email' => 'admin@panstore.test'],
                [
                    'name' => 'Admin Pan Store',
                    'password' => Hash::make('admin12345'),
                    'role' => 'admin',
                    'is_active' => true,
                ]
            );
        });

        // Mobile Legends (produk TokoVoucher "MLBB ID New", Region Indonesia)
        $game = Game::updateOrCreate(
            ['slug' => 'mobile-legends'],
            [
                'name' => 'Mobile Legends',
                'requires_server_id' => true,
                'is_active' => true,
            ]
        );

        // Kenaikan harga dari harga modal TokoVoucher, dalam persen
        $markupPersen = 12;

        // [nama, kode produk TokoVoucher, harga modal = "Harga kamu" di TokoVoucher per 15/11/2026]
        // Hanya produk yang terlihat Aktif di daftar TokoVoucher. MLBB3 dan 716 Diamonds ke atas sedang gangguan,
        // jadi tidak dimasukkan. Produk 257 sampai 355 Diamonds (termasuk Monthly Epic Bundle) belum dicek, jadi juga tidak dimasukkan.
        // Kalau harga di TokoVoucher berubah, ubah angkanya di sini lalu jalankan "php artisan db:seed" lagi,
        // atau ubah langsung di menu Produk panel admin.
        $produk = [
            ['5 Diamonds', 'MLBB5', 1621],
            ['10 Diamonds', 'MLBB10', 3243],
            ['12 Diamonds', 'MLBB12', 3780],
            ['14 Diamonds', 'MLBB14', 4864],
            ['15 Diamonds', 'MLBB15', 4864],
            ['17 Diamonds', 'MLBB17', 5402],
            ['18 Diamonds', 'MLBB18', 5940],
            ['19 Diamonds', 'MLBB19', 5940],
            ['20 Diamonds', 'MLBB20', 6486],
            ['28 Diamonds', 'MLBB28', 8643],
            ['30 Diamonds', 'MLBB30', 9721],
            ['33 Diamonds', 'MLBB33', 10264],
            ['36 Diamonds', 'MLBB36', 11341],
            ['42 Diamonds', 'MLBB42', 12898],
            ['44 Diamonds', 'MLBB44', 12967],
            ['45 Diamonds', 'MLBB45', 14045],
            ['46 Diamonds', 'MLBB46', 14583],
            ['50 Diamonds', 'MLBB50', 15661],
            ['Weekly Elite Bundle', 'MLBBWEP', 16130],
            ['54 Diamonds', 'MLBB54', 16211],
            ['56 Diamonds', 'MLBB56', 16748],
            ['59 Diamonds', 'MLBB59', 17290],
            ['60 Diamonds', 'MLBB60', 18271],
            ['64 Diamonds', 'MLBB64', 18911],
            ['66 Diamonds', 'MLBB66', 19883],
            ['65 Diamonds', 'MLBB65', 19991],
            ['70 Diamonds', 'MLBB70', 21070],
            ['71 Diamonds', 'MLBB71', 21070],
            ['74 Diamonds', 'MLBB74', 22154],
            ['75 Diamonds', 'MLBB75', 22688],
            ['84 Diamonds', 'MLBB84', 24723],
            ['85 Diamonds', 'MLBB85', 24854],
            ['81 Diamonds', 'MLBB81', 24854],
            ['88 Diamonds', 'MLBB88', 25936],
            ['92 Diamonds', 'MLBB92', 27405],
            ['100 Diamonds', 'MLBB100', 29715],
            ['Weekly Diamond Pass', 'MLBBWP', 31312],
            ['110 Diamonds', 'MLBB110', 32959],
            ['112 Diamonds', 'MLBB112', 33496],
            ['113 Diamonds', 'MLBB113', 33497],
            ['128 Diamonds', 'MLBB128', 37823],
            ['140 Diamonds', 'MLBB140', 41603],
            ['141 Diamonds', 'MLBB141', 41603],
            ['148 Diamonds', 'MLBB148', 43763],
            ['150 Diamonds', 'MLBB150', 44839],
            ['154 Diamonds', 'MLBB154', 45145],
            ['153 Diamonds', 'MLBB153', 45383],
            ['164 Diamonds', 'MLBB164', 49168],
            ['168 Diamonds', 'MLBB168', 49446],
            ['170 Diamonds', 'MLBB170', 49708],
            ['183 Diamonds', 'MLBB183', 54197],
            ['185 Diamonds', 'MLBB185', 54279],
            ['184 Diamonds', 'MLBB184', 54567],
            ['210 Diamonds', 'MLBB210', 62131],
            ['222 Diamonds', 'MLBB222', 65026],
            ['240 Diamonds', 'MLBB240', 70386],
            ['241 Diamonds', 'MLBB241', 70779],
            ['366 Diamonds', 'MLBB366', 106848],
            ['356 Diamonds', 'MLBB356', 108052],
            ['370 Diamonds', 'MLBB370', 108164],
            ['388 Diamonds', 'MLBB387', 114148],
            ['406 Diamonds', 'MLBB406', 118478],
            ['408 Diamonds', 'MLBB408', 118479],
            ['425 Diamonds', 'MLBB424', 123609],
            ['429 Diamonds', 'MLBB429', 125185],
            ['452 Diamonds', 'MLBB452', 132084],
            ['514 Diamonds', 'MLBB514', 150889],
            ['568 Diamonds', 'MLBB568', 161236],
            ['Twilight Pass', 'MLBBTP', 161316],
            ['600 Diamonds', 'MLBB600', 171444],
            ['601 Diamonds', 'MLBB601', 171449],
            ['642 Diamonds', 'MLBB642', 184260],
            ['702 Diamonds', 'MLBB702', 200474],
        ];

        foreach ($produk as [$nama, $sku, $modal]) {
            // Hitung dengan bilangan bulat dan dibulatkan ke atas: ceil(modal * (100 + markup) / 100)
            $harga = intdiv($modal * (100 + $markupPersen) + 99, 100);

            // withTrashed: kalau produk ini pernah dihapus, dimunculkan lagi
            $product = Product::withTrashed()->firstOrNew(['sku' => $sku]);
            $product->fill([
                'game_id' => $game->id,
                'name' => $nama,
                'cost_price' => $modal,
                'price' => $harga,
                'is_active' => true,
            ]);
            $product->deleted_at = null;
            $product->save();
        }

        // Produk lama (kode APIGames, contoh UPMBL5) disembunyikan. Riwayat pesanan tetap aman (soft delete).
        Product::where('game_id', $game->id)
            ->whereNotIn('sku', array_column($produk, 1))
            ->delete();
    }
}