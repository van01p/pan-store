@extends('layouts.app')

@section('title', 'Riwayat Top Up - Pan Store')

@section('content')
    <div class="head">
        <h1>Riwayat Top Up</h1>
        <a class="btn" href="{{ route('catalog.index') }}">+ Top up lagi</a>
    </div>

    <p class="hint">Berisi pesanan yang kamu buat saat sedang masuk ke akun ini.</p>

    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Kode pesanan</th>
                    <th>Produk</th>
                    <th>User ID</th>
                    <th class="num">Total</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td>{{ $o->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $o->order_code }}</td>
                    <td>{{ $o->game->name }} - {{ $o->product_name }}</td>
                    <td>{{ $o->game_user_id }}@if ($o->game_server_id) ({{ $o->game_server_id }})@endif</td>
                    <td class="num">Rp {{ number_format($o->price, 0, ',', '.') }}</td>
                    <td><span class="badge {{ $badge[$o->status] ?? 'off' }}">{{ $labels[$o->status] ?? $o->status }}</span></td>
                    <td><a class="btn light" href="{{ route('order.show', ['order_code' => $o->order_code]) }}">Lihat</a></td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada pesanan. <a href="{{ route('catalog.index') }}">Top up sekarang</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if ($orders->hasPages())
        <ul class="pagination">
            @if ($orders->previousPageUrl())
                <li><a href="{{ $orders->previousPageUrl() }}">&larr; Sebelumnya</a></li>
            @endif
            <li><span>Halaman {{ $orders->currentPage() }} dari {{ $orders->lastPage() }}</span></li>
            @if ($orders->nextPageUrl())
                <li><a href="{{ $orders->nextPageUrl() }}">Berikutnya &rarr;</a></li>
            @endif
        </ul>
    @endif
@endsection
