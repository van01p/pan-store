<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Order;
use App\Models\Product;
use App\Services\AccountChecker;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class CheckoutController extends Controller
{
    private const MESSAGES = [
        'required' => ':attribute wajib diisi.',
        'max' => ':attribute terlalu panjang.',
        'string' => ':attribute tidak valid.',
        'exists' => ':attribute tidak valid.',
    ];

    private const ATTRIBUTES = [
        'user_id' => 'User ID',
        'server_id' => 'Server ID',
        'product_id' => 'Nominal',
        'customer_contact' => 'Kontak',
    ];

    /**
     * Dipanggil lewat JavaScript saat pelanggan menekan tombol "Cek ID".
     */
    public function cekId(Request $request, Game $game, AccountChecker $checker): JsonResponse
    {
        abort_unless($game->is_active, 404);

        $data = $request->validate([
            'user_id' => ['required', 'string', 'max:50'],
            'server_id' => [$game->requires_server_id ? 'required' : 'nullable', 'string', 'max:20'],
        ], self::MESSAGES, self::ATTRIBUTES);

        try {
            $result = $checker->check($game, $data['user_id'], $data['server_id'] ?? null);
        } catch (RuntimeException $e) {
            report($e);

            return response()->json([
                'valid' => false,
                'nickname' => null,
                'message' => 'Layanan cek ID sedang tidak tersedia. Coba lagi nanti.',
                'detail' => config('panstore.id_check_debug') ? $e->getMessage().' | IP server: '.$this->ipServer() : null,
            ], 503);
        }

        return response()->json($result);
    }

    public function store(Request $request, Game $game, AccountChecker $checker, MidtransService $midtrans): RedirectResponse
    {
        abort_unless($game->is_active, 404);

        $data = $request->validate([
            'user_id' => ['required', 'string', 'max:50'],
            'server_id' => [$game->requires_server_id ? 'required' : 'nullable', 'string', 'max:20'],
            // Produk harus milik game ini, aktif, dan belum dihapus
            'product_id' => [
                'required',
                Rule::exists('products', 'id')
                    ->where('game_id', $game->id)
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'customer_contact' => ['nullable', 'string', 'max:100'],
        ], self::MESSAGES, self::ATTRIBUTES);

        $serverId = $game->requires_server_id ? ($data['server_id'] ?? null) : null;

        // Pesanan dicatat sebagai milik pelanggan hanya kalau yang login memang akun pelanggan
        $pelanggan = $request->user()?->isCustomer() ? $request->user() : null;

        // Cek ID ulang di server: hasil pengecekan di browser tidak boleh dipercaya begitu saja
        try {
            $result = $checker->check($game, $data['user_id'], $serverId);
        } catch (RuntimeException $e) {
            report($e);

            return back()->withInput()
                ->withErrors(['user_id' => 'Layanan cek ID sedang tidak tersedia. Coba lagi nanti.']);
        }

        if (! $result['valid']) {
            return back()->withInput()
                ->withErrors(['user_id' => $result['message'] ?? 'ID game tidak valid.']);
        }

        // Harga selalu diambil dari database, bukan dari form
        $product = Product::findOrFail($data['product_id']);
        $orderCode = $this->newOrderCode();

        // Minta halaman pembayaran ke Midtrans dulu. Kalau gagal, tidak ada pesanan yang dibuat.
        try {
            $snap = $midtrans->createSnapTransaction(
                orderCode: $orderCode,
                amount: (int) $product->price,
                itemId: $product->sku,
                itemName: $game->name.' - '.$product->name,
            );
        } catch (RuntimeException $e) {
            report($e);

            return back()->withInput()
                ->withErrors(['product_id' => 'Pembayaran sedang tidak tersedia. Coba lagi nanti.']);
        }

        $order = DB::transaction(function () use ($orderCode, $game, $product, $data, $serverId, $result, $snap, $pelanggan) {
            $order = Order::create([
                'user_id' => $pelanggan?->id,
                'order_code' => $orderCode,
                'game_id' => $game->id,
                'product_id' => $product->id,
                'game_user_id' => $data['user_id'],
                'game_server_id' => $serverId,
                'nickname' => $result['nickname'],
                // Kalau kontak dikosongkan, pakai email akun pelanggan
                'customer_contact' => ($data['customer_contact'] ?? null) ?: $pelanggan?->email,
                'product_name' => $product->name,
                'price' => $product->price,
                'cost_price' => $product->cost_price,
                'status' => Order::STATUS_PENDING,
            ]);

            $order->payments()->create([
                'method' => 'midtrans',
                'gateway' => 'midtrans',
                'amount' => $order->price,
                'status' => 'pending',
                'payload' => ['snap' => $snap],
            ]);

            return $order;
        });

        // Langsung ke halaman pembayaran Midtrans. Setelah bayar, Midtrans mengembalikan pelanggan
        // ke halaman pesanan (callbacks.finish di MidtransService).
        return redirect()->away($snap['redirect_url']);
    }

    public function show(string $orderCode): View
    {
        $order = Order::with(['game', 'product', 'payments'])
            ->where('order_code', $orderCode)
            ->firstOrFail();

        return view('order.show', compact('order'));
    }

    /**
     * Hanya dipakai saat ID_CHECK_DEBUG=true: IP publik server ini, untuk didaftarkan di Whitelist IP TokoVoucher.
     */
    private function ipServer(): string
    {
        try {
            return trim(Http::timeout(5)->get('https://api.ipify.org')->body());
        } catch (\Throwable) {
            return 'tidak diketahui';
        }
    }

    private function newOrderCode(): string
    {
        do {
            $code = 'PS'.now()->format('ymd').Str::upper(Str::random(8));
        } while (Order::where('order_code', $code)->exists());

        return $code;
    }
}