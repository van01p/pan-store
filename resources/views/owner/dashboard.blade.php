@extends('layouts.app')

@section('title', 'Dashboard Owner - Pan Store')

@section('content')
    @php
        $rp = fn ($angka) => 'Rp '.number_format((int) $angka, 0, ',', '.');
        $untungBulanIni = $bulanIni->pendapatan - $bulanIni->modal;
        $untungTotal = $semuaWaktu->pendapatan - $semuaWaktu->modal;
    @endphp

    <div class="head">
        <h1>Dashboard Owner</h1>
        <div>
            <a class="btn" href="{{ route('owner.reports.index') }}">Laporan penjualan</a>
            <a class="btn light" href="{{ route('owner.activity.index') }}">Aktivitas admin</a>
            <a class="btn light" href="{{ route('admin.orders.index') }}">Kelola pesanan</a>
        </div>
    </div>

    <p>Halo, {{ auth()->user()->name }}.</p>

    <h3>{{ $namaBulan }}</h3>
    <div class="stats">
        <div class="stat"><strong>{{ $bulanIni->jumlah }}</strong>Pesanan berhasil</div>
        <div class="stat"><strong>{{ $rp($bulanIni->pendapatan) }}</strong>Pendapatan</div>
        <div class="stat"><strong>{{ $rp($bulanIni->modal) }}</strong>Modal</div>
        <div class="stat"><strong>{{ $rp($untungBulanIni) }}</strong>Untung</div>
    </div>
    <p class="hint">Belum termasuk biaya Midtrans dan biaya transaksi APIGames.</p>

    <h3>Perlu perhatian</h3>
    <div class="stats">
        <a class="stat" href="{{ route('admin.orders.index', ['status' => 'paid']) }}">
            <strong>{{ $perluDitangani }}</strong>Sudah dibayar / sedang diproses
        </a>
        <a class="stat" href="{{ route('admin.orders.index', ['status' => 'pending']) }}">
            <strong>{{ $menungguBayar }}</strong>Menunggu pembayaran
        </a>
        <a class="stat" href="{{ route('admin.orders.index', ['status' => 'failed']) }}">
            <strong>{{ $jumlahRefund }}</strong>Gagal setelah dibayar ({{ $rp($nilaiRefund) }})
        </a>
    </div>

    @if ($daftarRefund->isNotEmpty())
        <h3>Gagal setelah dibayar</h3>
        <p class="hint">Pelanggan sudah membayar tapi top up gagal. Kirim ulang top up atau lakukan refund lewat dashboard Midtrans.</p>
        <div class="scroll">
            <table>
                <thead>
                    <tr><th>Waktu</th><th>Kode</th><th>Produk</th><th class="num">Total</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                @foreach ($daftarRefund as $o)
                    <tr>
                        <td>{{ $o->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $o->order_code }}</td>
                        <td>{{ $o->game->name }} - {{ $o->product_name }}</td>
                        <td class="num">{{ $rp($o->price) }}</td>
                        <td><a class="btn light" href="{{ route('admin.orders.show', $o) }}">Detail</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h3>Sepanjang waktu</h3>
    <div class="stats">
        <div class="stat"><strong>{{ $semuaWaktu->jumlah }}</strong>Pesanan berhasil</div>
        <div class="stat"><strong>{{ $rp($semuaWaktu->pendapatan) }}</strong>Pendapatan</div>
        <div class="stat"><strong>{{ $rp($untungTotal) }}</strong>Untung</div>
    </div>
@endsection
