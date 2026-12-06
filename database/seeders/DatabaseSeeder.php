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
        // Daftar sengaja diringkas: dari yang termurah, menengah, sampai termahal, ditambah 3 item spesial
        // (Weekly Elite Bundle, Weekly Diamond Pass, Twilight Pass). Produk lain di luar daftar ini disembunyikan
        // (soft delete) di bagian bawah, riwayat pesanan tetap aman.
        // Kalau harga di TokoVoucher berubah, ubah angkanya di sini lalu jalankan "php artisan db:seed" lagi,
        // atau ubah langsung di menu Produk panel admin.
        $produk = [
            ['5 Diamonds', 'MLBB5', 1621],
            ['20 Diamonds', 'MLBB20', 6486],
            ['50 Diamonds', 'MLBB50', 15661],
            ['100 Diamonds', 'MLBB100', 29715],
            ['170 Diamonds', 'MLBB170', 49708],
            ['240 Diamonds', 'MLBB240', 70386],
            ['429 Diamonds', 'MLBB429', 125185],
            ['702 Diamonds', 'MLBB702', 200474],
            ['Weekly Elite Bundle', 'MLBBWEP', 16130],
            ['Weekly Diamond Pass', 'MLBBWP', 31312],
            ['Twilight Pass', 'MLBBTP', 161316],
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