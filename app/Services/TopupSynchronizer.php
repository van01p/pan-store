<?php

namespace App\Services;

use App\Models\Order;
use App\Models\TopupAttempt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TopupSynchronizer
{
    public const OK = 'ok';
    public const TIDAK_ADA = 'tidak_ada';

    public function __construct(private TopupProvider $provider)
    {
    }

    /**
     * Menerapkan status dari penyedia (webhook, respons transaksi, atau cek status) ke percobaan top up
     * dan ke pesanan. Keaslian data harus sudah diperiksa oleh pemanggil.
     *
     * @param  array  $d  data transaksi dari penyedia (trx_id, ref_id, status, sn, message, ...)
     */
    public function apply(string $refId, array $d): string
    {
        return DB::transaction(function () use ($refId, $d) {
            $attempt = TopupAttempt::where('ref_id', $refId)->lockForUpdate()->first();

            if (! $attempt) {
                return self::TIDAK_ADA;
            }

            $order = Order::whereKey($attempt->order_id)->lockForUpdate()->firstOrFail();

            $kode = $this->petakanStatus((string) ($d['status'] ?? ''));
            $berubah = $attempt->status !== $kode;

            $attempt->status = $kode;
            $attempt->trx_id = $this->teks($d['trx_id'] ?? null) ?? $attempt->trx_id;
            $attempt->sn = $this->teks($d['sn'] ?? null) ?? $attempt->sn;
            $attempt->message = $this->teks($d['message'] ?? null) ?? $attempt->message;
            $attempt->payload = $d;
            $attempt->save();

            // Hanya percobaan terbaru yang menentukan status pesanan
            $terbaru = (int) $order->topups()->max('id') === $attempt->id;

            if (! $terbaru) {
                if ($kode === 'success' && $berubah) {
                    $this->catat($order, 'PERINGATAN: percobaan lama '.$attempt->ref_id.' dilaporkan Sukses. Periksa kemungkinan top up ganda.');
                    $order->save();
                }

                return self::OK;
            }

            if ($kode === 'success') {
                if ($order->status !== Order::STATUS_SUCCESS) {
                    if ($order->status === Order::STATUS_FAILED) {
                        $this->catat($order, $this->provider->name().' melaporkan Sukses setelah pesanan ditandai Gagal. Status diubah menjadi Berhasil.');
                    }

                    $order->status = Order::STATUS_SUCCESS;
                    $order->completed_at = now();
                    $order->provider_ref = $attempt->trx_id ?? $order->provider_ref;
                    $this->catat($order, 'Top up sukses.'.($attempt->sn ? ' SN: '.$attempt->sn : ''));
                }
            } elseif ($kode === 'failed') {
                if (in_array($order->status, [Order::STATUS_PAID, Order::STATUS_PROCESSING], true)) {
                    $order->status = Order::STATUS_FAILED;
                    $order->completed_at = now();
                    $this->catat($order, 'Top up gagal di '.$this->provider->name().($attempt->sn ? ': '.$attempt->sn : '.').' Pembayaran sudah diterima, jadi kirim ulang top up atau lakukan refund.');
                }
            } else {
                // pending, processing, partial, review
                if (in_array($order->status, [Order::STATUS_PAID, Order::STATUS_PROCESSING], true)) {
                    $order->status = Order::STATUS_PROCESSING;
                    $order->completed_at = null;
                }

                if (in_array($kode, ['partial', 'review'], true) && $berubah) {
                    $this->catat($order, 'Status top up "'.($d['status'] ?? $kode).'": perlu ditangani manual. Cek di dashboard '.$this->provider->name().' lalu ubah status pesanan.');
                }
            }

            $order->save();

            return self::OK;
        });
    }

    /**
     * Penyedia menolak transaksi dengan pesan error (misalnya saldo kurang, IP belum di-whitelist). Transaksi tidak dibuat.
     */
    public function tandaiDitolak(string $refId, string $pesan): void
    {
        DB::transaction(function () use ($refId, $pesan) {
            $attempt = TopupAttempt::where('ref_id', $refId)->lockForUpdate()->first();

            if (! $attempt) {
                return;
            }

            $order = Order::whereKey($attempt->order_id)->lockForUpdate()->firstOrFail();

            $attempt->status = 'failed';
            $attempt->message = $pesan;
            $attempt->save();

            if (in_array($order->status, [Order::STATUS_PAID, Order::STATUS_PROCESSING], true)) {
                $order->status = Order::STATUS_FAILED;
                $order->completed_at = now();
                $this->catat($order, 'Top up ditolak '.$this->provider->name().': '.$pesan.'. Pembayaran sudah diterima, jadi kirim ulang top up setelah masalahnya beres atau lakukan refund.');
                $order->save();
            }
        });
    }

    /**
     * Timeout / error HTTP: hasilnya belum pasti, jadi dianggap Pending.
     */
    public function tandaiBelumPasti(string $refId, string $pesan): void
    {
        DB::transaction(function () use ($refId, $pesan) {
            $attempt = TopupAttempt::where('ref_id', $refId)->lockForUpdate()->first();

            if (! $attempt) {
                return;
            }

            $order = Order::whereKey($attempt->order_id)->lockForUpdate()->firstOrFail();

            $attempt->status = 'pending';
            $attempt->message = $pesan;
            $attempt->save();

            $this->catat($order, 'Hasil top up belum pasti ('.$pesan.'). Tunggu laporan otomatis atau klik "Cek status top up".');
            $order->save();
        });
    }

    private function petakanStatus(string $status): string
    {
        return match (mb_strtolower(trim($status))) {
            'sukses', 'success' => 'success',
            'gagal', 'failed' => 'failed',
            'pending' => 'pending',
            'proses', 'processing' => 'processing',
            'sukses sebagian' => 'partial',
            'validasi provider' => 'review',
            default => $this->statusTakDikenal($status),
        };
    }

    private function statusTakDikenal(string $status): string
    {
        Log::warning('Status transaksi top up tidak dikenal, dianggap pending', ['status' => $status]);

        return 'pending';
    }

    private function teks(mixed $nilai): ?string
    {
        if (! is_scalar($nilai)) {
            return null;
        }

        $nilai = trim((string) $nilai);

        return $nilai === '' ? null : $nilai;
    }

    private function catat(Order $order, string $teks): void
    {
        $baris = '['.now()->format('d/m/Y H:i').' '.$this->provider->name().'] '.$teks;
        $order->note = $order->note ? $order->note."\n".$baris : $baris;
    }
}
