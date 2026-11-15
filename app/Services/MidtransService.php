<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class MidtransService
{
    /**
     * Membuat transaksi Snap dan mengembalikan token + redirect_url halaman pembayaran Midtrans.
     *
     * @return array{token: string, redirect_url: string}
     *
     * @throws RuntimeException kalau Midtrans tidak bisa dihubungi atau menolak permintaan
     */
    public function createSnapTransaction(string $orderCode, int $amount, string $itemId, string $itemName): array
    {
        $serverKey = $this->serverKey();

        $payload = [
            'transaction_details' => [
                'order_id' => $orderCode,
                'gross_amount' => $amount,
            ],
            'item_details' => [[
                'id' => Str::limit($itemId, 50, ''),
                'price' => $amount,
                'quantity' => 1,
                'name' => Str::limit($itemName, 50, ''),
            ]],
            'callbacks' => [
                'finish' => route('order.show', ['order_code' => $orderCode]),
            ],
            'expiry' => [
                'unit' => 'minutes',
                'duration' => (int) config('panstore.midtrans.expiry_minutes', 60),
            ],
        ];

        try {
            // Autentikasi: Basic Auth dengan Server Key sebagai username dan password kosong
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->post($this->snapUrl().'/snap/v1/transactions', $payload);
        } catch (ConnectionException) {
            throw new RuntimeException('Tidak bisa menghubungi Midtrans (timeout atau masalah jaringan).');
        }

        if ($response->failed()) {
            $detail = $response->json('error_messages');
            $detail = is_array($detail) ? implode('; ', $detail) : 'tanpa detail';

            throw new RuntimeException('Midtrans menolak pembuatan transaksi (HTTP '.$response->status().'): '.$detail);
        }

        $token = $response->json('token');
        $redirectUrl = $response->json('redirect_url');

        if (! is_string($token) || $token === '' || ! is_string($redirectUrl) || $redirectUrl === '') {
            throw new RuntimeException('Respons Midtrans tidak berisi token / redirect_url.');
        }

        return ['token' => $token, 'redirect_url' => $redirectUrl];
    }

    /**
     * Menanyakan status transaksi langsung ke Midtrans (Get Status API).
     * Kalau pelanggan belum memilih metode bayar, Midtrans membalas status_code "404".
     *
     * @throws RuntimeException kalau Midtrans tidak bisa dihubungi atau Server Key ditolak
     */
    public function getStatus(string $orderCode): array
    {
        $serverKey = $this->serverKey();

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(15)
                ->get($this->apiUrl().'/v2/'.rawurlencode($orderCode).'/status');
        } catch (ConnectionException) {
            throw new RuntimeException('Tidak bisa menghubungi Midtrans (timeout atau masalah jaringan).');
        }

        if ($response->status() === 401) {
            throw new RuntimeException('Midtrans menolak Server Key (HTTP 401). Cek MIDTRANS_SERVER_KEY dan mode sandbox/production.');
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw new RuntimeException('Respons status Midtrans bukan JSON (HTTP '.$response->status().').');
        }

        return $json;
    }

    /**
     * Memastikan notifikasi benar-benar dari Midtrans:
     * signature_key = SHA512(order_id + status_code + gross_amount + kunci)
     *
     * Kunci: di dashboard Midtrans versi baru dipakai "Signature Secret Key" (MIDTRANS_SIGNATURE_KEY),
     * di versi lama dipakai Server Key. Keduanya dicoba.
     *
     * gross_amount dicoba apa adanya dan dalam format 2 desimal ("10000.00"), karena
     * kalau angkanya sempat terbaca sebagai bilangan, ".00" di belakangnya bisa hilang.
     */
    public function isValidSignature(array $notification): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (! isset($notification[$field]) || ! is_scalar($notification[$field])) {
                return false;
            }
        }

        $diterima = strtolower(trim((string) $notification['signature_key']));
        $awal = (string) $notification['order_id'].(string) $notification['status_code'];

        $kandidatNominal = array_unique([
            (string) $notification['gross_amount'],
            number_format((float) $notification['gross_amount'], 2, '.', ''),
        ]);

        foreach ($this->kunciSignature() as $kunci) {
            foreach ($kandidatNominal as $nominal) {
                if (hash_equals(hash('sha512', $awal.$nominal.$kunci), $diterima)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function kunciSignature(): array
    {
        $kunci = [];

        $signatureKey = trim((string) config('panstore.midtrans.signature_key'));
        if ($signatureKey !== '') {
            $kunci[] = $signatureKey;
        }

        $kunci[] = $this->serverKey();

        return array_values(array_unique($kunci));
    }

    private function serverKey(): string
    {
        // trim: spasi atau baris baru yang tidak sengaja ikut di .env membuat signature tidak cocok
        $key = trim((string) config('panstore.midtrans.server_key'));

        if ($key === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diisi di .env.');
        }

        return $key;
    }

    private function snapUrl(): string
    {
        return config('panstore.midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    private function apiUrl(): string
    {
        return config('panstore.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }
}