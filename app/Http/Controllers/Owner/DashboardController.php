<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    // Tanggal penjualan = saat pesanan selesai (Berhasil)
    private const TANGGAL = 'COALESCE(orders.completed_at, orders.paid_at, orders.created_at)';

    public function __invoke(): View
    {
        $awal = now()->startOfMonth();
        $akhir = now()->endOfMonth();

        $bulanIni = Order::where('status', Order::STATUS_SUCCESS)
            ->whereBetween(DB::raw(self::TANGGAL), [$awal, $akhir])
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(price), 0) as pendapatan, COALESCE(SUM(cost_price), 0) as modal')
            ->first();

        $semuaWaktu = Order::where('status', Order::STATUS_SUCCESS)
            ->selectRaw('COUNT(*) as jumlah, COALESCE(SUM(price), 0) as pendapatan, COALESCE(SUM(cost_price), 0) as modal')
            ->first();

        // Pesanan yang sudah dibayar tapi gagal di top up: uang pelanggan perlu dikirim ulang topupnya atau di-refund
        $queryRefund = Order::where('status', Order::STATUS_FAILED)
            ->whereHas('payments', fn ($q) => $q->where('status', 'paid'));

        return view('owner.dashboard', [
            'bulanIni' => $bulanIni,
            'semuaWaktu' => $semuaWaktu,
            'perluDitangani' => Order::whereIn('status', [Order::STATUS_PAID, Order::STATUS_PROCESSING])->count(),
            'menungguBayar' => Order::where('status', Order::STATUS_PENDING)->count(),
            'jumlahRefund' => (clone $queryRefund)->count(),
            'nilaiRefund' => (int) (clone $queryRefund)->sum('price'),
            'daftarRefund' => (clone $queryRefund)->with('game')->latest()->limit(5)->get(),
            'namaBulan' => ReportController::BULAN[(int) $awal->format('n')].' '.$awal->format('Y'),
        ]);
    }
}
