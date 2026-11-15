<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pesanan contoh untuk menguji panel admin, laporan bulanan, dan aktivitas owner.
 *
 * Jalankan: php artisan db:seed --class=DemoOrderSeeder
 * Aman dijalankan ulang: pesanan contoh lama (kode diawali DEMO) dihapus dulu.
 *
 * Pembayaran contoh memakai method "demo", bukan "midtrans", jadi tombol "Kirim top up"
 * TIDAK akan pernah mengirim pesanan contoh ke APIGames (ProcessTopUp mewajibkan pembayaran Midtrans).
 */
class DemoOrderSeeder extends Seeder
{
    private const JUMLAH_BERHASIL = 40;

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('DemoOrderSeeder tidak boleh dijalankan di production.');
        }

        $game = Game::where('slug', 'mobile-legends')->first();

        if (! $game || $game->products()->doesntExist()) {
            throw new RuntimeException('Jalankan "php artisan db:seed" dulu supaya game dan produk Mobile Legends ada.');
        }

        // Produk murah lebih sering terjual, seperti di toko sungguhan
        $produk = $game->products()->orderBy('price')->take(10)->get()->values();
        $admin = User::where('role', 'admin')->where('is_active', true)->first();
        $owner = User::where('role', 'owner')->where('is_active', true)->first();

        mt_srand(2026); // hasil selalu sama setiap dijalankan

        DB::transaction(function () use ($game, $produk, $admin, $owner) {
            // Hapus contoh lama (payments dan topup_attempts ikut terhapus lewat cascade)
            Order::where('order_code', 'like', 'DEMO%')->delete();

            $sekarang = now();
            $nomor = 0;

            // 1) Pesanan berhasil, tersebar dari Januari sampai hari ini
            for ($i = 0; $i < self::JUMLAH_BERHASIL; $i++) {
                $bulan = mt_rand(1, $sekarang->month);
                $hariMaks = $bulan === $sekarang->month ? max(1, $sekarang->day - 1) : 28;
                $selesai = Carbon::create($sekarang->year, $bulan, mt_rand(1, $hariMaks), mt_rand(8, 22), mt_rand(0, 59));

                // Kira-kira sepertiga ditandai manual oleh admin/owner, sisanya "Otomatis"
                $penangan = match (mt_rand(1, 3)) {
                    1 => $admin?->id,
                    2 => $owner?->id,
                    default => null,
                };

                $this->buat(++$nomor, $game, $produk[$this->indeksProduk()], Order::STATUS_SUCCESS, $selesai, $penangan, true);
            }

            // 2) Pesanan yang perlu ditangani hari ini
            $this->buat(++$nomor, $game, $produk[0], Order::STATUS_PAID, $sekarang->copy()->subMinutes(15), null, true);
            $this->buat(++$nomor, $game, $produk[2], Order::STATUS_PAID, $sekarang->copy()->subMinutes(5), null, true);
            $this->buat(++$nomor, $game, $produk[4], Order::STATUS_PROCESSING, $sekarang->copy()->subMinutes(30), $admin?->id, true);

            // 3) Gagal setelah dibayar (muncul di "perlu refund" dashboard owner)
            $this->buat(++$nomor, $game, $produk[3], Order::STATUS_FAILED, $sekarang->copy()->subHours(3), $admin?->id, true,
                'Contoh: top up gagal di provider, perlu kirim ulang atau refund.');

            // 4) Belum dibayar dan kedaluwarsa
            $this->buat(++$nomor, $game, $produk[1], Order::STATUS_PENDING, $sekarang->copy()->subMinutes(2), null, false);
            $this->buat(++$nomor, $game, $produk[5], Order::STATUS_EXPIRED, $sekarang->copy()->subDays(2), null, false);
        });

        $this->command?->info('Pesanan contoh dibuat. Kode pesanannya diawali DEMO.');
    }

    private function buat(int $nomor, Game $game, $product, string $status, Carbon $waktu, ?int $penangan, bool $sudahBayar, ?string $catatan = null): void
    {
        $dibuat = $waktu->copy()->subMinutes(mt_rand(3, 20));
        $selesai = in_array($status, [Order::STATUS_SUCCESS, Order::STATUS_FAILED], true) ? $waktu : null;

        $order = new Order();
        $order->forceFill([
            'order_code' => sprintf('DEMO%s%04d', $dibuat->format('ymd'), $nomor),
            'game_id' => $game->id,
            'product_id' => $product->id,
            'game_user_id' => (string) mt_rand(100000000, 999999999),
            'game_server_id' => (string) mt_rand(1000, 9999),
            'nickname' => 'Pemain'.mt_rand(100, 999),
            'customer_contact' => null,
            'product_name' => $product->name,
            'price' => $product->price,
            'cost_price' => $product->cost_price,
            'status' => $status,
            'handled_by' => $penangan,
            'note' => $catatan,
            'paid_at' => $sudahBayar ? $dibuat->copy()->addMinutes(2) : null,
            'completed_at' => $selesai,
            'created_at' => $dibuat,
            'updated_at' => $selesai ?? $dibuat,
        ]);
        $order->timestamps = false;
        $order->save();

        $payment = $order->payments()->make();
        $payment->forceFill([
            'method' => 'demo',
            'gateway' => 'demo',
            'reference' => $order->order_code,
            'amount' => $order->price,
            'status' => $sudahBayar ? 'paid' : ($status === Order::STATUS_EXPIRED ? 'expired' : 'pending'),
            'paid_at' => $order->paid_at,
            'created_at' => $dibuat,
            'updated_at' => $dibuat,
        ]);
        $payment->timestamps = false;
        $payment->save();
    }

    /** Indeks 0-9, condong ke produk murah. */
    private function indeksProduk(): int
    {
        return min(9, (int) floor((mt_rand(0, 1000) / 1000) ** 2 * 10));
    }
}