<?php

namespace App\Http\Controllers;

use App\Services\TokoVoucherService;
use App\Services\TopupSynchronizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Laporan status transaksi dari TokoVoucher (pending -> sukses / gagal).
 * Isi URL ini di member.tokovoucher.net: https://domainmu/tokovoucher/webhook
 */
class TokoVoucherWebhookController extends Controller
{
    public function __invoke(Request $request, TokoVoucherService $tokovoucher, TopupSynchronizer $sync): JsonResponse
    {
        $d = $request->all();
        $refId = is_scalar($d['ref_id'] ?? null) ? (string) $d['ref_id'] : '';

        // Opsional: batasi hanya IP TokoVoucher (isi TOKOVOUCHER_WEBHOOK_IPS di .env)
        $ipDiizinkan = (array) config('panstore.tokovoucher.webhook_ips', []);
        if ($ipDiizinkan !== [] && ! in_array($request->ip(), $ipDiizinkan, true)) {
            Log::warning('Webhook TokoVoucher dari IP yang tidak diizinkan', ['ip' => $request->ip()]);

            return response()->json(['message' => 'IP tidak diizinkan.'], 403);
        }

        if ($refId === '' || ! $tokovoucher->isValidWebhook($request->header('X-TokoVoucher-Authorization'), $refId)) {
            Log::warning('Webhook TokoVoucher dengan autentikasi tidak valid', [
                'ref_id' => $refId !== '' ? $refId : null,
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Autentikasi tidak valid.'], 403);
        }

        if ($sync->apply($refId, $d) === TopupSynchronizer::TIDAK_ADA) {
            return response()->json(['message' => 'ref_id tidak ditemukan.'], 404);
        }

        return response()->json(['message' => 'OK']);
    }
}
