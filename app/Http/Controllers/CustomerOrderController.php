<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Riwayat top up milik pelanggan yang login.
 */
class CustomerOrderController extends Controller
{
    public const LABELS = [
        'pending' => 'Menunggu pembayaran',
        'paid' => 'Pembayaran diterima',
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

    public function index(Request $request): View
    {
        $orders = $request->user()
            ->orders()
            ->with('game')
            ->latest()
            ->paginate(20);

        return view('customer.orders', [
            'orders' => $orders,
            'labels' => self::LABELS,
            'badge' => self::BADGE,
        ]);
    }
}
