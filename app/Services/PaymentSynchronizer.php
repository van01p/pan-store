<?php

namespace App\Services;

use App\Jobs\ProcessTopUp;
use App\Models\Order;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentSynchronizer
{
    public const OK = 'ok';
    public const TIDAK_ADA = 'tidak_ada';
    public const NOMINAL_BEDA = 'nominal_beda';

    /**
     * Menerapkan data status dari Midtrans (notifikasi atau Get Status API) ke pesanan dan pembayaran.
     * Keaslian data harus sudah diperiksa oleh pemanggil.
     */
    public function apply(array $n): string
    {
        $dispatchOrderId = null;

        $hasil = DB::transaction(function () use ($n, &$dispatchOrderId) {
            // Kunci baris pesanan: pembaruan yang datang bersamaan diproses satu per satu
            $order = Order::where('order_code', $n['order_id'] ?? '')->lockForUpdate()->first();

            if (! $order) {
                return self::TIDAK_ADA;
            }

            // Nominal dari Midtrans harus sama dengan nominal pesanan
            if ((int) round((float) ($n['gross_amount'] ?? 0)) !== $order->price) {
                Log::warning('Nominal dari Midtrans tidak cocok dengan pesanan', [
                    'order_code' => $order->order_code,
                ]);

                return self::NOMINAL_BEDA;
            }

            $payment = $order->payments()->where('method', 'midtrans')->latest('id')->first()
                ?? $order->payments()->create([
                    'method' => 'midtrans',
                    'gateway' => 'midtrans',
                    'amount' => $order->price,
                    'status' => 'pending',
                ]);

            $status = (string) ($n['transaction_status'] ?? '');
            $fraud = $n['fraud_status'] ?? null;

            $berhasil = (string) ($n['status_code'] ?? '') === '200'
                && in_array($status, ['settlement', 'capture'], true)
                && ($fraud === null || $fraud === 'accept');

            // Simpan data terbaru dari Midtrans (tanpa signature_key)
            $payload = $payment->payload ?? [];
            $payload['notification'] = Arr::except($n, ['signature_key']);
            $payment->payload = $payload;

            if (! empty($n['transaction_id'])) {
                $payment->reference = (string) $n['transaction_id'];
            }

            // Status hanya boleh berubah dari "pending". Data yang telat atau urutannya terbalik
            // (misalnya "pending" datang setelah "settlement") tidak boleh menurunkan status.
            if ($payment->status === 'pending' && $order->status === Order::STATUS_PENDING) {
                if ($berhasil) {
                    $payment->status = 'paid';
                    $payment->paid_at = now();
                    $order->status = Order::STATUS_PAID;
                    $order->paid_at = now();
                    $dispatchOrderId = $order->id;
                } elseif (in_array($status, ['deny', 'cancel', 'failure'], true)) {
                    $payment->status = 'failed';
                    $order->status = Order::STATUS_FAILED;
                } elseif ($status === 'expire') {
                    $payment->status = 'expired';
                    $order->status = Order::STATUS_EXPIRED;
                }
                // "pending" dan status lain (misalnya authorize): status pesanan tidak berubah
            }

            $payment->save();
            $order->save();

            return self::OK;
        });

        // Pesanan baru saja lunas: kirim top up ke APIGames (kalau TOPUP_MODE=apigames).
        // Berjalan sesudah respons dikirim, jadi tidak memperlambat Midtrans atau admin.
        if ($dispatchOrderId !== null) {
            ProcessTopUp::dispatchAfterResponse($dispatchOrderId);
        }

        return $hasil;
    }
}
