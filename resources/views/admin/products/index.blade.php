@extends('layouts.app')

@section('title', 'Produk - Pan Store')

@section('content')
    <div class="head">
        <h1>Produk</h1>
        <a class="btn" href="{{ route('admin.products.create', $gameId ? ['game' => $gameId] : []) }}">+ Tambah Produk</a>
    </div>

    <form method="GET" action="{{ route('admin.products.index') }}" style="max-width: 320px; margin-bottom: 16px;">
        <select name="game" onchange="this.form.submit()">
            <option value="">Semua game</option>
            @foreach ($games as $g)
                <option value="{{ $g->id }}" @selected($gameId === $g->id)>{{ $g->name }}</option>
            @endforeach
        </select>
    </form>

    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th>Game</th>
                    <th>Produk</th>
                    <th>Kode</th>
                    <th class="num">Modal</th>
                    <th class="num">Harga jual</th>
                    <th class="num">Untung</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($products as $p)
                @php
                    $untung = $p->price - $p->cost_price;
                    $persen = $p->cost_price > 0 ? round($untung / $p->cost_price * 100, 1) : 0;
                @endphp
                <tr>
                    <td>{{ $p->game->name }}</td>
                    <td>{{ $p->name }}</td>
                    <td>{{ $p->sku }}</td>
                    <td class="num">Rp {{ number_format($p->cost_price, 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($p->price, 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($untung, 0, ',', '.') }} ({{ $persen }}%)</td>
                    <td>
                        <span class="badge {{ $p->is_active ? '' : 'off' }}">
                            {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <a class="btn light" href="{{ route('admin.products.edit', $p) }}">Edit</a>
                        <form class="inline" method="POST" action="{{ route('admin.products.destroy', $p) }}"
                              onsubmit="return confirm('Hapus produk ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada produk.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
