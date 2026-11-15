<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessTopUp;
use App\Models\Order;
use App\Services\MidtransService;
use App\Services\PaymentSynchronizer;
use App\Services\TopupProvider;
use App\Services\TopupSynchronizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class OrderController extends Controller
{
    public const LABELS = [
        'pending' => 'Menunggu pembayaran',
        'paid' => 'Sudah dibayar',
        'processing' => 'Sedang diproses',
        'success' => 'Berhasil',
        'failed' => 'Gagal',
        'expired' => 'Kedaluwarsa',
    ];

    public const BADGE = [
        'pending' => 'wait',
        'paid' => 'wait',
        'processing' => 'wait',
        'success' => '',
        'failed' => 'bad',
        'expired' => 'off',
    ];

    // Perubahan status manual yang diizinkan. Status "paid" hanya datang dari Midtrans.
    private const TRANSISI = [
        'paid' => ['processing', 'success', 'failed'],
        'processing' => ['success', 'failed'],
        'failed' => ['processing'], // coba proses ulang
    ];

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $q = trim($request->string('q')->toString());

        $orders = Order::with(['game', 'handler'])
            ->when(array_key_exists($status, self::LABELS), fn ($query) => $query->where('status', $status))
            // Filter gabungan: pesanan yang perlu ditangani (sudah dibayar + sedang diproses)
            ->when($status === 'perlu', fn ($query) => $query->whereIn('status', ['paid', 'processing']))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';

                $query->where(function ($w) use ($like) {
                    $w->where('order_code', 'like', $like)
                        ->orWhere('game_user_id', 'like', $like)
                        ->orWhere('nickname', 'like', $like);
                });
            })
            ->latest()
            ->limit(200)
            ->get();

        return view('admin.orders.index', [
            'orders' => $orders,
            'status' => $status,
            'q' => $q,
            'labels' => self::LABELS,
            'badge' => self::BADGE,
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['game', 'product', 'handler', 'payments', 'topups', 'user']);

        return view('admin.orders.show', [
            'order' => $order,
            'next' => self::TRANSISI[$order->status] ?? [],
            'labels' => self::LABELS,
            'badge' => self::BADGE,
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['processing', 'success', 'failed'])],
            'note' => ['nullable', 'string', 'max:500', Rule::requiredIf($request->input('status') === 'failed')],
        ], [
            'status.required' => 'Pilih status baru.',
            'status.in' => 'Status tidak valid.',
            'note.required' => 'Catatan wajib diisi kalau pesanan ditandai gagal.',
            'note.max' => 'Catatan maksimal 500 karakter.',
        ]);

        $user = $request->user();

        $berhasil = DB::transaction(function () use ($order, $data, $user) {
            // Ambil ulang dengan kunci: kalau admin lain sudah mengubah status, form ini sudah basi
            $fresh = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($data['status'], self::TRANSISI[$fresh->status] ?? [], true)) {
                return false;
            }

            $fresh->status = $data['status'];
            $fresh->handled_by = $user->id;
            $fresh->completed_at = in_array($data['status'], ['success', 'failed'], true) ? now() : null;

            if (! empty($data['note'])) {
                $baris = '['.now()->format('d/m/Y H:i').' '.$user->name.'] '.$data['note'];
                $fresh->note = $fresh->note ? $fresh->note."\n".$baris : $baris;
            }

            $fresh->save();

            return true;
        });

        if (! $berhasil) {
            return back()->withErrors(['status' => 'Status pesanan sudah berubah atau perubahan itu tidak diizinkan. Muat ulang halaman ini.']);
        }

        return back()->with('success', 'Status pesanan diperbarui menjadi "'.self::LABELS[$data['status']].'".');
    }

    /**
     * Menanyakan status pembayaran langsung ke Midtrans (berguna kalau notifikasi belum masuk).
     */
    public function cekMidtrans(Order $order, MidtransService $midtrans, PaymentSynchronizer $sync): RedirectResponse
    {
        try {
            $data = $midtrans->getStatus($order->order_code);
        } catch (RuntimeException $e) {
            report($e);

            return back()->with('error', 'Gagal menghubungi Midtrans. Coba lagi sebentar lagi.');
        }

        // Midtrans membalas "404" kalau pelanggan belum memilih metode pembayaran
        if ((string) ($data['status_code'] ?? '') === '404') {
            return back()->with('info', 'Midtrans belum punya transaksi untuk pesanan ini. Biasanya pelanggan belum memilih metode pembayaran.');
        }

        // Kalau respons membawa signature, harus cocok. Kalau tidak ada, kita percaya pada panggilan
        // yang terautentikasi dengan Server Key lewat HTTPS.
        if (isset($data['signature_key']) && ! $midtrans->isValidSignature($data)) {
            Log::warning('Respons status Midtrans tidak lolos pemeriksaan signature', ['order_code' => $order->order_code]);

            return back()->with('error', 'Respons dari Midtrans tidak lolos pemeriksaan keaslian.');
        }

        $hasil = $sync->apply($data);

        if ($hasil === PaymentSynchronizer::NOMINAL_BEDA) {
            return back()->with('error', 'Nominal dari Midtrans tidak cocok dengan pesanan ini. Periksa manual di dashboard Midtrans.');
        }

        $order->refresh();

        return back()->with('success', 'Status di Midtrans: '.($data['transaction_status'] ?? '-').'. Status pesanan sekarang: '.self::LABELS[$order->status].'.');
    }

    /**
     * Menanyakan status top up langsung ke penyedia (berguna kalau laporan otomatis belum masuk).
     */
    public function cekApigames(Order $order, TopupProvider $provider, TopupSynchronizer $sync): RedirectResponse
    {
        $nama = $provider->name();
        $attempt = $order->topups()->latest('id')->first();

        if (! $attempt) {
            return back()->with('info', 'Belum ada percobaan top up ke '.$nama.' untuk pesanan ini.');
        }

        try {
            $hasil = $provider->getStatus($attempt->ref_id);
        } catch (RuntimeException $e) {
            report($e);

            return back()->with('error', 'Gagal menghubungi '.$nama.'. Pastikan kredensial di .env sudah diisi.');
        }

        if ($hasil['outcome'] === 'accepted') {
            $sync->apply($attempt->ref_id, $hasil['data']);
            $order->refresh();

            return back()->with('success', 'Status di '.$nama.': '.($hasil['data']['status'] ?? '-').'. Status pesanan sekarang: '.self::LABELS[$order->status].'.');
        }

        if ($hasil['outcome'] === 'rejected') {
            return back()->with('error', $nama.': '.$hasil['message']);
        }

        return back()->with('info', 'Belum bisa memastikan status di '.$nama.' ('.$hasil['message'].'). Coba lagi sebentar lagi.');
    }

    /**
     * Mengirim (atau mengirim ulang) top up ke penyedia. Semua pemeriksaan keamanan dilakukan di ProcessTopUp.
     */
    public function kirimTopup(Order $order, TopupProvider $provider): RedirectResponse
    {
        if (config('panstore.topup_mode') === 'manual') {
            return back()->with('error', 'Top up otomatis belum diaktifkan (atur TOPUP_MODE=tokovoucher di .env).');
        }

        if (! in_array($order->status, ['paid', 'failed'], true)) {
            return back()->with('error', 'Pesanan dengan status ini tidak bisa dikirim ke '.$provider->name().'.');
        }

        ProcessTopUp::dispatchAfterResponse($order->id);

        return back()->with('info', 'Permintaan top up dikirim ke '.$provider->name().'. Muat ulang halaman ini beberapa detik lagi untuk melihat hasilnya.');
    }
}
