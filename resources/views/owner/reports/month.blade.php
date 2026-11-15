@extends('layouts.app')

@section('title', 'Laporan '.$namaBulan.' '.$tahun.' - Pan Store')

@section('content')
    @php $rp = fn ($angka) => 'Rp '.number_format((int) $angka, 0, ',', '.'); @endphp

    <div class="head">
        <h1>Laporan {{ $namaBulan }} {{ $tahun }}</h1>
        <div>
            <a class="btn" href="{{ route('owner.reports.csv', ['tahun' => $tahun, 'bulan' => $bulan]) }}">Unduh CSV</a>
            <a class="btn light" href="{{ route('owner.reports.index', ['tahun' => $tahun]) }}">&larr; Kembali</a>
        </div>
    </div>

    <div class="stats">
        <div class="stat"><strong>{{ $orders->count() }}</strong>Pesanan berhasil</div>
        <div class="stat"><strong>{{ $rp($pendapatan) }}</strong>Pendapatan</div>
        <div class="stat"><strong>{{ $rp($modal) }}</strong>Modal</div>
        <div class="stat"><strong>{{ $rp($pendapatan - $modal) }}</strong>Untung</div>
    </div>
    <p class="hint">Belum termasuk biaya Midtrans dan biaya transaksi APIGames.</p>

    <h3>Per produk</h3>
    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th class="num">Terjual</th>
                    <th class="num">Pendapatan</th>
                    <th class="num">Untung</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($perProduk as $nama => $p)
                <tr>
                    <td>{{ $nama }}</td>
                    <td class="num">{{ $p['jumlah'] }}</td>
                    <td class="num">{{ $rp($p['pendapatan']) }}</td>
                    <td class="num">{{ $rp($p['pendapatan'] - $p['modal']) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Belum ada penjualan di bulan ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <h3>Daftar pesanan</h3>
    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th>Selesai</th>
                    <th>Kode</th>
                    <th>Produk</th>
                    <th>User ID</th>
                    <th class="num">Harga jual</th>
                    <th class="num">Untung</th>
                    <th>Ditangani</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($orders as $o)
                @php $waktu = $o->completed_at ?? $o->paid_at ?? $o->created_at; @endphp
                <tr>
                    <td>{{ $waktu->format('d/m/Y H:i') }}</td>
                    <td>{{ $o->order_code }}</td>
                    <td>{{ $o->game->name }} - {{ $o->product_name }}</td>
                    <td>{{ $o->game_user_id }}@if ($o->game_server_id) ({{ $o->game_server_id }})@endif</td>
                    <td class="num">{{ $rp($o->price) }}</td>
                    <td class="num">{{ $rp($o->price - $o->cost_price) }}</td>
                    <td>{{ $o->handler?->name ?? 'Otomatis' }}</td>
                    <td><a class="btn light" href="{{ route('admin.orders.show', $o) }}">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada pesanan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
