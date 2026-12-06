<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Integrasi TokoVoucher (https://docs.tokovoucher.net).
 *
 * Signature semua request dan header webhook: md5(MEMBER_CODE:SECRET:REF_ID)
 * Status transaksi: "pending", "sukses", "gagal". Error request: {"status": 0, "error_msg": "..."}
 */
class TokoVoucherService implements TopupProvider
{
    public function name(): string
    {
        return 'TokoVoucher';
    }

    public function createTransaction(string $refId, string $productCode, string $destination, ?string $serverId): array
    {
        return $this->post('/v1/transaksi', [
            'ref_id' => $refId,
            'produk' => $productCode,
            'tujuan' => $destination,
            'server_id' => $serverId ?? '', // string kosong kalau game tidak punya Server ID
            'member_code' => $this->memberCode(),
            'signature' => $this->signature($refId),
        ], 30);
    }

    public function getStatus(string $refId): array
    {
        return $this->post('/v1/transaksi/status', [
            'ref_id' => $refId,
            'member_code' => $this->memberCode(),
            'signature' => $this->signature($refId),
        ], 15);
    }

    /**
     * Webhook TokoVoucher membawa header X-TokoVoucher-Authorization = md5(MEMBER_CODE:SECRET:REF_ID).
     */
    public function isValidWebhook(?string $header, string $refId): bool
    {
        if (! is_string($header) || trim($header) === '') {
            return false;
        }

        return hash_equals($this->signature($refId), strtolower(trim($header)));
    }

    public function ensureConfigured(): void
    {
        $this->memberCode();
        $this->secret();
    }

    private function post(string $path, array $payload, int $timeout): array
    {
        try {
            // Dipaksa lewat IPv4: Whitelist IP TokoVoucher harus cocok dengan alamat yang mereka lihat,
            // dan koneksi IPv6 membuat alamat itu berbeda dari IPv4 yang didaftarkan.
            $response = Http::acceptJson()
                ->asJson()
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout($timeout)
                ->post($this->baseUrl().$path, $payload);
        } catch (ConnectionException) {
            // Pesan asli sengaja tidak diteruskan (bisa memuat data sensitif)
            return ['outcome' => 'unknown', 'message' => 'Timeout atau masalah jaringan saat menghubungi TokoVoucher.', 'data' => null];
        }

        return $this->interpret($response);
    }

    private function interpret(Response $response): array
    {
        // Error HTTP: hasilnya belum pasti, jadi dianggap Pending
        if (! $response->successful()) {
            return ['outcome' => 'unknown', 'message' => 'TokoVoucher membalas HTTP '.$response->status().'.', 'data' => null];
        }

        $json = $response->json();

        if (! is_array($json)) {
            return ['outcome' => 'unknown', 'message' => 'Respons TokoVoucher bukan JSON.', 'data' => null];
        }

        $status = $json['status'] ?? null;

        // Transaksi tercatat di TokoVoucher (statusnya bisa pending, sukses, atau gagal)
        if (is_string($status) && in_array(strtolower(trim($status)), ['pending', 'sukses', 'gagal'], true)) {
            return ['outcome' => 'accepted', 'message' => null, 'data' => $json];
        }

        // {"status": 0, "error_msg": "..."}: request ditolak, transaksi tidak dibuat
        if ($status === 0 || $status === '0' || isset($json['error_msg'])) {
            return ['outcome' => 'rejected', 'message' => (string) ($json['error_msg'] ?? 'Ditolak oleh TokoVoucher.'), 'data' => null];
        }

        return ['outcome' => 'unknown', 'message' => 'Respons TokoVoucher tidak dikenali.', 'data' => null];
    }

    private function signature(string $refId): string
    {
        return md5($this->memberCode().':'.$this->secret().':'.$refId);
    }

    private function memberCode(): string
    {
        $v = trim((string) config('panstore.tokovoucher.member_code'));

        if ($v === '') {
            throw new RuntimeException('TOKOVOUCHER_MEMBER_CODE belum diisi di .env.');
        }

        return $v;
    }

    private function secret(): string
    {
        $v = trim((string) config('panstore.tokovoucher.secret'));

        if ($v === '') {
            throw new RuntimeException('TOKOVOUCHER_SECRET belum diisi di .env.');
        }

        return $v;
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('panstore.tokovoucher.base_url', 'https://api.tokovoucher.net'), '/');
    }
}