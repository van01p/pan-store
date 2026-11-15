<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\TopupAttempt;
use App\Services\TopupProvider;
use App\Services\TopupSynchronizer;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Mengirim top up ke penyedia (TokoVoucher) untuk satu pesanan yang sudah dibayar.
 * Dipanggil dengan ProcessTopUp::dispatchAfterResponse($orderId), jadi berjalan sesudah
 * respons dikirim ke pemanggil (Midtrans / admin) dan tidak butuh queue worker.
 */
class ProcessTopUp
{
    use Dispatchable;

    public function __construct(public int $orderId)
    {
    }

    public function handle(TopupProvider $provider, TopupSynchronizer $sync): void
    {
        // Mode manual (bawaan): top up diproses admin di luar sistem
        if (config('panstore.topup_mode') === 'manual') {
            return;
        }

        try {
            $provider->ensureConfigured();
        } catch (Throwable $e) {
            report($e);

            return; // pesanan tetap "Sudah dibayar", admin bisa memprosesnya manual
        }

        // 1) Klaim pesanan dalam satu transaksi database supaya tidak terkirim dua kali
        $attemptId = DB::transaction(function () {
            $order = Order::whereKey($this->orderId)->lockForUpdate()->first();

            if (! $order || ! in_array($order->status, [Order::STATUS_PAID, Order::STATUS_FAILED], true)) {
                return null;
            }

            // Wajib sudah dibayar lewat Midtrans (pesanan gagal karena pembayaran ditolak tidak boleh di-top up)
            $sudahBayar = $order->payments()
                ->where('method', 'midtrans')
                ->where('status', 'paid')
                ->exists();

            if (! $sudahBayar) {
                return null;
            }

            // Jangan kirim lagi kalau masih ada percobaan yang berjalan atau sudah sukses
            $adaBerjalan = $order->topups()
                ->whereIn('status', ['sending', 'pending', 'processing', 'partial', 'review', 'success'])
                ->exists();

            if ($adaBerjalan) {
                return null;
            }

            $urutan = $order->topups()->count() + 1;
            $refId = $urutan === 1 ? $order->order_code : $order->order_code.'-'.$urutan;

            $attempt = $order->topups()->create([
                'ref_id' => $refId,
                'product_code' => $order->product->sku,
                'status' => 'sending',
            ]);

            $order->status = Order::STATUS_PROCESSING;
            $order->completed_at = null;
            $order->save();

            return $attempt->id;
        });

        if ($attemptId === null) {
            return;
        }

        $attempt = TopupAttempt::with('order')->findOrFail($attemptId);
        $order = $attempt->order;

        // 2) Panggil penyedia
        try {
            $hasil = $provider->createTransaction(
                $attempt->ref_id,
                $attempt->product_code,
                $order->game_user_id,
                $order->game_server_id,
            );
        } catch (Throwable $e) {
            report($e);

            $hasil = ['outcome' => 'unknown', 'message' => 'Terjadi kesalahan saat menghubungi '.$provider->name().'.', 'data' => null];
        }

        // 3) Catat hasilnya
        if ($hasil['outcome'] === 'accepted') {
            $sync->apply($attempt->ref_id, $hasil['data']);
        } elseif ($hasil['outcome'] === 'rejected') {
            $sync->tandaiDitolak($attempt->ref_id, (string) $hasil['message']);
        } else {
            $sync->tandaiBelumPasti($attempt->ref_id, (string) $hasil['message']);
        }
    }
}
