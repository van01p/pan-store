<?php

namespace App\Services;

use App\Models\Game;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class AccountChecker
{
    // Hasil "ID valid" disimpan sebentar supaya cek ulang saat checkout tidak dihitung lagi
    // (cek ID di TokoVoucher / APIGames berbayar per cek).
    private const CACHE_MENIT = 10;

    public function __construct(private TokoVoucherService $tokovoucher)
    {
    }

    /**
     * @return array{valid: bool, nickname: ?string, message: ?string}
     *
     * @throws RuntimeException kalau layanan pengecekan sedang tidak bisa dipakai
     */
    public function check(Game $game, string $userId, ?string $serverId): array
    {
        // 1) Cek format dulu: ID yang jelas ngawur tidak perlu dikirim ke penyedia (berbayar)
        $salahFormat = $this->checkFormat($game, $userId, $serverId);
        if ($salahFormat !== null) {
            return $salahFormat;
        }

        // 2) Pakai hasil valid yang masih tersimpan
        $mode = (string) config('panstore.id_checker');
        $key = 'idcheck:'.sha1($mode.'|'.$game->id.'|'.$userId.'|'.($serverId ?? ''));

        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        // 3) Tanya penyedia
        $result = match ($mode) {
            'tokovoucher' => $this->checkViaTokoVoucher($game, $userId, $serverId),
            'apigames' => $this->checkViaApiGames($game, $userId, $serverId),
            default => $this->checkFake($userId),
        };

        // Hanya hasil valid yang disimpan; yang tidak valid selalu dicek ulang
        if ($result['valid']) {
            Cache::put($key, $result, now()->addMinutes(self::CACHE_MENIT));
        }

        return $result;
    }

    private function checkFormat(Game $game, string $userId, ?string $serverId): ?array
    {
        if (! preg_match('/^\d{5,12}$/', $userId)) {
            return $this->tidakValid('User ID harus berupa angka 5 sampai 12 digit.');
        }

        if ($game->requires_server_id && ! preg_match('/^\d{1,6}$/', (string) $serverId)) {
            return $this->tidakValid('Server ID harus berupa angka.');
        }

        return null;
    }

    /**
     * Hanya untuk uji coba. Semua ID yang formatnya benar dianggap valid.
     */
    private function checkFake(string $userId): array
    {
        return ['valid' => true, 'nickname' => 'Pemain-'.substr($userId, -4), 'message' => null];
    }

    /**
     * Cek ID lewat TokoVoucher: membeli produk cek ID (contoh CEKML) seperti transaksi biasa.
     * Kalau ID ditemukan, nickname dikirim di kolom "sn". Kalau masih pending, status dicek ulang sebentar.
     */
    private function checkViaTokoVoucher(Game $game, string $userId, ?string $serverId): array
    {
        $kode = config('panstore.tokovoucher.cek_id_codes')[$game->slug] ?? null;

        if ($kode === null) {
            throw new RuntimeException('Game "'.$game->slug.'" belum punya kode cek ID TokoVoucher di config/panstore.php.');
        }

        $refId = 'CEK'.now()->format('ymdHis').Str::upper(Str::random(6));
        $zona = $game->requires_server_id ? trim((string) $serverId) : '';

        $hasil = $this->tokovoucher->createTransaction($refId, $kode, $userId, $zona !== '' ? $zona : null);

        // Masih diproses: tunggu sebentar lalu tanyakan statusnya (maksimal sekitar 6 detik)
        for ($i = 0; $i < 3 && $this->statusTokoVoucher($hasil) === 'pending'; $i++) {
            sleep(2);
            $hasil = $this->tokovoucher->getStatus($refId);
        }

        if ($hasil['outcome'] === 'rejected') {
            // Contoh: saldo kurang, IP belum di-whitelist. Bukan salah pelanggan.
            throw new RuntimeException('TokoVoucher menolak cek ID: '.$hasil['message']);
        }

        $status = $this->statusTokoVoucher($hasil);
        $sn = trim((string) ($hasil['data']['sn'] ?? ''));

        if ($status === 'sukses') {
            $nickname = $this->ambilNickname($sn);

            Log::info('Cek ID TokoVoucher sukses', ['ref_id' => $refId, 'sn' => $sn]);

            return ['valid' => true, 'nickname' => $nickname, 'message' => null];
        }

        if ($status === 'gagal') {
            Log::info('Cek ID TokoVoucher gagal', ['ref_id' => $refId, 'sn' => $sn]);

            return $this->tidakValid('ID game tidak ditemukan. Periksa lagi User ID dan Server ID.');
        }

        throw new RuntimeException('Cek ID TokoVoucher belum selesai atau tidak dikenali ('.($hasil['message'] ?? 'status '.$status).').');
    }

    private function statusTokoVoucher(array $hasil): ?string
    {
        if ($hasil['outcome'] !== 'accepted') {
            return null;
        }

        return strtolower(trim((string) ($hasil['data']['status'] ?? '')));
    }

    /**
     * Kolom "sn" berisi nickname, kadang dengan awalan seperti "Nickname:" atau "Username =".
     */
    private function ambilNickname(string $sn): ?string
    {
        $nama = preg_replace('/^\s*(nick\s*name|nickname|username|user\s*name|nama)\s*[:=]\s*/i', '', $sn);
        $nama = trim((string) $nama, " \t\n\r\0\x0B.-");

        return $nama !== '' ? mb_substr($nama, 0, 50) : null;
    }

    /**
     * Cek Akun Game APIGames: GET /merchant/{merchant_id}/cek-username/{game_code}
     * Signature = md5(merchant_id . secret_key). Berbayar per cek.
     *
     * APIGAMES_ML_ZONE_FORMAT=auto : coba semua format Server ID satu per satu sampai ada yang diterima,
     * lalu format yang berhasil dicatat di log ("APIGames format zona berhasil").
     */
    private function checkViaApiGames(Game $game, string $userId, ?string $serverId): array
    {
        $cfg = config('panstore.apigames');
        $merchantId = (string) ($cfg['merchant_id'] ?? '');
        $secretKey = (string) ($cfg['secret_key'] ?? '');
        $gameCode = $cfg['game_codes'][$game->slug] ?? null;
        $format = (string) ($cfg['ml_zone_format'] ?? 'none');

        if ($merchantId === '' || $secretKey === '') {
            throw new RuntimeException('APIGAMES_MERCHANT_ID / APIGAMES_SECRET_KEY belum diisi di .env.');
        }

        if ($gameCode === null) {
            throw new RuntimeException('Game "'.$game->slug.'" belum punya kode cek ID di config/panstore.php.');
        }

        $url = rtrim($cfg['base_url'], '/')
            .'/merchant/'.rawurlencode($merchantId)
            .'/cek-username/'.rawurlencode($gameCode);

        $daftarFormat = $format === 'auto'
            ? ['zone_id', 'concat', 'paren', 'pipe', 'space', 'server_id', 'none']
            : [$format];

        foreach ($daftarFormat as $f) {
            $query = ['signature' => md5($merchantId.$secretKey)]
                + $this->parameterId($game, $userId, $serverId, $f);

            try {
                $response = Http::timeout(10)->acceptJson()->get($url, $query);
            } catch (ConnectionException $e) {
                // Pesan aslinya memuat URL lengkap beserta signature, jadi hanya bagian awalnya
                // (jenis error cURL) yang diambil, dan dibuang sama sekali kalau ada tanda URL.
                $penyebab = trim((string) preg_replace('/\s*\(see https?:.*$/s', '', $e->getMessage()));

                if ($penyebab === '' || stripos($penyebab, 'http') !== false || stripos($penyebab, 'signature') !== false) {
                    $penyebab = 'penyebab tidak diketahui';
                }

                throw new RuntimeException('Tidak bisa menghubungi APIGames: '.mb_substr($penyebab, 0, 200));
            }

            if ($response->failed()) {
                throw new RuntimeException('APIGames membalas HTTP '.$response->status().' saat cek username.');
            }

            $json = $response->json();

            // Respons normal: data.is_valid true (ditemukan) atau false (tidak ditemukan)
            if (is_array($json) && isset($json['data']['is_valid'])) {
                if (filter_var($json['data']['is_valid'], FILTER_VALIDATE_BOOLEAN)) {
                    $nickname = trim((string) ($json['data']['username'] ?? ''));

                    Log::info('APIGames format zona berhasil', ['format_zona' => $f]);

                    return ['valid' => true, 'nickname' => $nickname !== '' ? $nickname : null, 'message' => null];
                }

                Log::warning('APIGames: ID tidak ditemukan', ['format_zona' => $f]);

                continue;
            }

            // APIGames menolak bentuk ID-nya (contoh pesan: "Invalid User ID Or Zone ID")
            $pesanApi = is_array($json) ? (string) ($json['error_msg'] ?? $json['message'] ?? '') : '';

            if (preg_match('/invalid\s+user\s*id|zone\s*id/i', $pesanApi) === 1) {
                Log::warning('APIGames menolak User ID / Zone ID', ['pesan' => $pesanApi, 'format_zona' => $f]);

                continue;
            }

            throw new RuntimeException('Respons cek username APIGames tidak dikenali: '.($pesanApi !== '' ? $pesanApi : 'tanpa pesan'));
        }

        return $this->tidakValid('ID game tidak valid. Periksa lagi User ID dan Server ID.');
    }

    /**
     * Dokumentasi APIGames hanya mencantumkan parameter user_id dan tidak menjelaskan cara mengirim
     * Zone/Server ID untuk Mobile Legends. Format yang dipakai diatur lewat APIGAMES_ML_ZONE_FORMAT di .env.
     */
    private function parameterId(Game $game, string $userId, ?string $serverId, string $format): array
    {
        $zona = $game->requires_server_id ? trim((string) $serverId) : '';

        if ($zona === '') {
            return ['user_id' => $userId];
        }

        return match ($format) {
            'paren' => ['user_id' => $userId.'('.$zona.')'],
            'concat' => ['user_id' => $userId.$zona],
            'pipe' => ['user_id' => $userId.'|'.$zona],
            'space' => ['user_id' => $userId.' '.$zona],
            'zone_id' => ['user_id' => $userId, 'zone_id' => $zona],
            'server_id' => ['user_id' => $userId, 'server_id' => $zona],
            default => ['user_id' => $userId],
        };
    }

    private function tidakValid(string $pesan): array
    {
        return ['valid' => false, 'nickname' => null, 'message' => $pesan];
    }
}