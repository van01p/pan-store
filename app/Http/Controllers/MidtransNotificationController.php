<?php

namespace App\Http\Controllers;

use App\Services\MidtransService;
use App\Services\PaymentSynchronizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, MidtransService $midtrans, PaymentSynchronizer $sync): JsonResponse
    {
        $n = $request->all();

        // Tolak notifikasi yang bukan dari Midtrans
        if (! $midtrans->isValidSignature($n)) {
            Log::warning('Notifikasi Midtrans dengan signature tidak valid', [
                'order_id' => is_scalar($n['order_id'] ?? null) ? $n['order_id'] : null,
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Signature tidak valid.'], 403);
        }

        return match ($sync->apply($n)) {
            PaymentSynchronizer::TIDAK_ADA => response()->json(['message' => 'Pesanan tidak ditemukan.'], 404),
            PaymentSynchronizer::NOMINAL_BEDA => response()->json(['message' => 'Nominal tidak cocok.'], 422),
            default => response()->json(['message' => 'OK']),
        };
    }
}
