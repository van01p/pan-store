<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public const BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    // Tanggal penjualan = saat pesanan selesai (Berhasil). Cadangan: waktu dibayar, lalu waktu dibuat.
    private const TANGGAL = 'COALESCE(orders.completed_at, orders.paid_at, orders.created_at)';

    /**
     * Laporan penjualan perbulan dalam satu tahun.
     */
    public function index(Request $request): View
    {
        $tahun = max(2000, min(2100, (int) $request->input('tahun', now()->year)));

        $tahunTersedia = Order::where('status', Order::STATUS_SUCCESS)
            ->selectRaw('DISTINCT '.$this->tahunSql().' as tahun')
            ->pluck('tahun')
            ->map(fn ($t) => (int) $t)
            ->push(now()->year)
            ->push($tahun)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $baris = Order::where('status', Order::STATUS_SUCCESS)
            ->whereRaw($this->tahunSql().' = ?', [$tahun])
            ->selectRaw($this->bulanSql().' as bulan, COUNT(*) as jumlah, SUM(price) as pendapatan, SUM(cost_price) as modal')
            ->groupBy('bulan')
            ->get()
            ->keyBy('bulan');

        $data = [];
        $total = ['jumlah' => 0, 'pendapatan' => 0, 'modal' => 0, 'untung' => 0];

        for ($b = 1; $b <= 12; $b++) {
            $r = $baris->get($b);
            $jumlah = (int) ($r->jumlah ?? 0);
            $pendapatan = (int) ($r->pendapatan ?? 0);
            $modal = (int) ($r->modal ?? 0);

            $data[$b] = [
                'jumlah' => $jumlah,
                'pendapatan' => $pendapatan,
                'modal' => $modal,
                'untung' => $pendapatan - $modal,
            ];

            $total['jumlah'] += $jumlah;
            $total['pendapatan'] += $pendapatan;
            $total['modal'] += $modal;
            $total['untung'] += $pendapatan - $modal;
        }

        return view('owner.reports.index', [
            'tahun' => $tahun,
            'tahunTersedia' => $tahunTersedia,
            'data' => $data,
            'total' => $total,
            'maks' => max(1, max(array_column($data, 'pendapatan'))),
            'bulan' => self::BULAN,
        ]);
    }

    /**
     * Rincian satu bulan: ringkasan per produk dan daftar pesanan.
     */
    public function month(int $tahun, int $bulan): View
    {
        [$orders, $awal] = $this->ambilPesananBulan($tahun, $bulan);

        $perProduk = $orders
            ->groupBy(fn ($o) => $o->game->name.' - '.$o->product_name)
            ->map(fn ($g) => [
                'jumlah' => $g->count(),
                'pendapatan' => (int) $g->sum('price'),
                'modal' => (int) $g->sum('cost_price'),
            ])
            ->sortByDesc('jumlah');

        return view('owner.reports.month', [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'namaBulan' => self::BULAN[$bulan],
            'orders' => $orders,
            'perProduk' => $perProduk,
            'pendapatan' => (int) $orders->sum('price'),
            'modal' => (int) $orders->sum('cost_price'),
        ]);
    }

    /**
     * Unduh rincian satu bulan sebagai CSV (bisa dibuka di Excel).
     */
    public function csv(int $tahun, int $bulan): StreamedResponse
    {
        [$orders] = $this->ambilPesananBulan($tahun, $bulan);

        $nama = sprintf('penjualan-%04d-%02d.csv', $tahun, $bulan);

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8 dengan benar

            $tulis = fn (array $baris) => fputcsv($out, array_map([$this, 'amankanCsv'], $baris), ',', '"', '');

            $tulis(['Waktu selesai', 'Kode pesanan', 'Game', 'Produk', 'User ID', 'Server ID', 'Nickname',
                'Harga jual', 'Modal', 'Untung', 'ID transaksi APIGames', 'Ditangani oleh']);

            foreach ($orders as $o) {
                $waktu = $o->completed_at ?? $o->paid_at ?? $o->created_at;

                $tulis([
                    $waktu->format('Y-m-d H:i'),
                    $o->order_code,
                    $o->game->name,
                    $o->product_name,
                    $o->game_user_id,
                    $o->game_server_id ?? '',
                    $o->nickname ?? '',
                    (int) $o->price,
                    (int) $o->cost_price,
                    (int) ($o->price - $o->cost_price),
                    $o->provider_ref ?? '',
                    $o->handler?->name ?? 'Otomatis',
                ]);
            }

            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // YEAR() dan MONTH() hanya ada di MySQL/MariaDB. SQLite memakai strftime().
    private function tahunSql(): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', ".self::TANGGAL.') AS INTEGER)'
            : 'YEAR('.self::TANGGAL.')';
    }

    private function bulanSql(): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "CAST(strftime('%m', ".self::TANGGAL.') AS INTEGER)'
            : 'MONTH('.self::TANGGAL.')';
    }

    private function ambilPesananBulan(int $tahun, int $bulan): array
    {
        abort_unless($tahun >= 2000 && $tahun <= 2100 && $bulan >= 1 && $bulan <= 12, 404);

        $awal = Carbon::create($tahun, $bulan, 1)->startOfMonth();
        $akhir = (clone $awal)->endOfMonth();

        $orders = Order::with(['game', 'handler'])
            ->where('status', Order::STATUS_SUCCESS)
            ->whereBetween(DB::raw(self::TANGGAL), [$awal, $akhir])
            ->orderBy(DB::raw(self::TANGGAL))
            ->get();

        return [$orders, $awal];
    }

    /**
     * Nickname dan User ID berasal dari pelanggan. Sel yang diawali = + - @ bisa dibaca Excel sebagai rumus,
     * jadi diberi tanda petik di depannya.
     */
    public function amankanCsv(mixed $nilai): mixed
    {
        if (is_string($nilai) && preg_match('/^[=+\-@\t\r]/', $nilai) === 1) {
            return "'".$nilai;
        }

        return $nilai;
    }
}
