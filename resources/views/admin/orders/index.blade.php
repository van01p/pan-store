@extends('layouts.app')

@section('title', 'Pesanan - Pan Store')

@section('content')
    <div class="head">
        <h1>Pesanan</h1>
    </div>

    <form class="filters" method="GET" action="{{ route('admin.orders.index') }}">
        <select name="status" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <option value="perlu" @selected($status === 'perlu')>Perlu ditangani (dibayar + diproses)</option>
            @foreach ($labels as $kode => $label)
                <option value="{{ $kode }}" @selected($status === $kode)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari kode pesanan / User ID / nickname">
        <button type="submit">Cari</button>
        @if ($status !== '' || $q !== '')
            <a class="btn light" href="{{ route('admin.orders.index') }}">Reset</a>
        @endif
    </form>

    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Kode</th>
                    <th>Produk</th>
                    <th>User ID</th>
                    <th class="num">Total</th>
                    <th>Status</th>
                    <th>Ditangani</th>
                    <th>Aksi</th>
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
                    <td>{{ $o->handler?->name ?? '-' }}</td>
                    <td><a class="btn light" href="{{ route('admin.orders.show', $o) }}">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="8">Tidak ada pesanan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <p class="hint">Menampilkan maksimal 200 pesanan terbaru.</p>
@endsection