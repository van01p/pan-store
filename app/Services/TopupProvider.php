<?php

namespace App\Services;

/**
 * Penyedia top up otomatis (TokoVoucher, APIGames, ...).
 * Semua penyedia mengembalikan hasil dengan bentuk yang sama supaya ProcessTopUp dan
 * TopupSynchronizer tidak perlu tahu penyedia mana yang dipakai.
 *
 * Hasil "outcome":
 *   accepted = penyedia menerima transaksi, "data" berisi detailnya (status, trx_id, sn, message, ...)
 *   rejected = penyedia menolak (saldo kurang, IP belum di-whitelist, dll), transaksi TIDAK dibuat
 *   unknown  = timeout / error HTTP / respons aneh. Harus dianggap Pending, jangan langsung dikirim ulang.
 */
interface TopupProvider
{
    /** Nama yang tampil di panel admin, contoh "TokoVoucher". */
    public function name(): string;

    /**
     * @return array{outcome: string, message: ?string, data: ?array}
     */
    public function createTransaction(string $refId, string $productCode, string $destination, ?string $serverId): array;

    /**
     * @return array{outcome: string, message: ?string, data: ?array}
     */
    public function getStatus(string $refId): array;

    /**
     * @throws \RuntimeException kalau kredensial belum diisi di .env
     */
    public function ensureConfigured(): void;
}
