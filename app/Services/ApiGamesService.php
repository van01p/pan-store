<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Integrasi APIGames. Tidak dipakai lagi untuk top up (diganti TokoVoucher),
 * tapi tetap disimpan kalau suatu saat TOPUP_MODE=apigames dipakai lagi.
 */
class ApiGamesService implements TopupProvider
{
    public function name(): string
    {
        return 'APIGames';
    }

    /**
     * Kirim transaksi top up (API Versi 2, method POST).
     *
     * @return array{outcome: string, message: ?string, data: ?array}
     */
    public function createTransaction(string $refId, string $productCode, string $destination, ?string $serverId): array
    {
        $payload = [
            'ref_id' => $refId,
            'merchant_id' => $this->merchantId(),
            'produk' => $productCode,
            'tujuan' => $destination,
            'server_id' => $serverId ?? '', // string kosong kalau game tidak punya Server ID
            'signature' => $this->signature($refId),
        ];

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->timeout(20)
                ->post($this->baseUrl().'/v2/transaksi', $payload);
        } catch (ConnectionException) {
            // Pesan asli sengaja tidak diteruskan (bisa memuat data sensitif)
            return ['outcome' => 'unknown', 'message' => 'Timeout atau masalah jaringan saat menghubungi APIGames.', 'data' => null];
        }

        return $this->interpret($response);
    }

    /**
     * Cek status transaksi (API Versi 2). Dipakai sebagai cadangan kalau webhook tidak masuk.
     *
     * @return array{outcome: string, message: ?string, data: ?array}
     */
    public function getStatus(string $refId): array
    {
        try {
            $response = Http::acceptJson()
                ->timeout(15)
                ->get($this->baseUrl().'/v2/transaksi/status', [
                    'merchant_id' => $this->merchantId(),
                    'ref_id' => $refId,
                    'signature' => $this->signature($refId),
                ]);
        } catch (ConnectionException) {
            return ['outcome' => 'unknown', 'message' => 'Timeout atau masalah jaringan saat menghubungi APIGames.', 'data' => null];
        }

        return $this->interpret($response);
    }

    /**
     * Webhook dari APIGames membawa header X-Apigames-Authorization = md5(merchant_id:secret_key:ref_id).
     */
    public function isValidWebhook(?string $header, string $refId, mixed $merchantId): bool
    {
        if (! is_string($header) || trim($header) === '') {
            return false;
        }

        if ($merchantId !== null && (string) $merchantId !== $this->merchantId()) {
            return false;
        }

        return hash_equals($this->signature($refId), strtolower(trim($header)));
    }

    /**
     * @throws RuntimeException kalau kredensial belum diisi di .env
     */
    public function ensureConfigured(): void
    {
        $this->merchantId();
        $this->secretKey();
    }

    private function signature(string $refId): string
    {
        return md5($this->merchantId().':'.$this->secretKey().':'.$refId);
    }

    private function interpret(Response $response): array
    {
        // Aturan APIGames: semua HTTP error dianggap Pending
        if (! $response->successful()) {
            return ['outcome' => 'unknown', 'message' => 'APIGames membalas HTTP '.$response->status().'.', 'data' => null];
        }

        $json = $response->json();

        if (! is_array($json)) {
            return ['outcome' => 'unknown', 'message' => 'Respons APIGames bukan JSON.', 'data' => null];
        }

        $status = (int) ($json['status'] ?? -1);

        if ($status === 1 && is_array($json['data'] ?? null)) {
            return ['outcome' => 'accepted', 'message' => null, 'data' => $json['data']];
        }

        if ($status === 0) {
            return ['outcome' => 'rejected', 'message' => (string) ($json['error_msg'] ?? 'Ditolak oleh APIGames.'), 'data' => null];
        }

        return ['outcome' => 'unknown', 'message' => 'Respons APIGames tidak dikenali.', 'data' => null];
    }

    private function merchantId(): string
    {
        $v = (string) config('panstore.apigames.merchant_id');

        if ($v === '') {
            throw new RuntimeException('APIGAMES_MERCHANT_ID belum diisi di .env.');
        }

        return $v;
    }

    private function secretKey(): string
    {
        $v = (string) config('panstore.apigames.secret_key');

        if ($v === '') {
            throw new RuntimeException('APIGAMES_SECRET_KEY belum diisi di .env.');
        }

        return $v;
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('panstore.apigames.base_url'), '/');
    }
}
