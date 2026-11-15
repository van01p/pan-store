<?php

namespace App\Http\Controllers;

use App\Services\ApiGamesService;
use App\Services\TopupSynchronizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ApiGamesWebhookController extends Controller
{
    public function __invoke(Request $request, ApiGamesService $api, TopupSynchronizer $sync): JsonResponse
    {
        $d = $request->all();
        $refId = is_scalar($d['ref_id'] ?? null) ? (string) $d['ref_id'] : '';

        // Opsional: batasi hanya IP APIGames (isi APIGAMES_WEBHOOK_IPS di .env)
        $ipDiizinkan = (array) config('panstore.apigames.webhook_ips', []);
        if ($ipDiizinkan !== [] && ! in_array($request->ip(), $ipDiizinkan, true)) {
            Log::warning('Webhook APIGames dari IP yang tidak diizinkan', ['ip' => $request->ip()]);

            return response()->json(['message' => 'IP tidak diizinkan.'], 403);
        }

        if ($refId === '' || ! $api->isValidWebhook($request->header('X-Apigames-Authorization'), $refId, $d['merchant_id'] ?? null)) {
            Log::warning('Webhook APIGames dengan autentikasi tidak valid', [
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
