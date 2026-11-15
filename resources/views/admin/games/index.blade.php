@extends('layouts.app')

@section('title', 'Game - Pan Store')

@section('content')
    <div class="head">
        <h1>Game</h1>
        <a class="btn" href="{{ route('admin.games.create') }}">+ Tambah Game</a>
    </div>

    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th>Gambar</th>
                    <th>Nama</th>
                    <th>Slug</th>
                    <th>Server ID</th>
                    <th class="num">Produk</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($games as $game)
                <tr>
                    <td>
                        @if ($game->image)
                            <img class="thumb" src="{{ asset('storage/'.$game->image) }}" alt="{{ $game->name }}">
                        @else
                            <div class="thumb"></div>
                        @endif
                    </td>
                    <td>{{ $game->name }}</td>
                    <td>{{ $game->slug }}</td>
                    <td>{{ $game->requires_server_id ? 'Ya' : 'Tidak' }}</td>
                    <td class="num">{{ $game->products_count }}</td>
                    <td>
                        <span class="badge {{ $game->is_active ? '' : 'off' }}">
                            {{ $game->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <a class="btn light" href="{{ route('admin.products.index', ['game' => $game->id]) }}">Produk</a>
                        <a class="btn light" href="{{ route('admin.games.edit', $game) }}">Edit</a>
                        <form class="inline" method="POST" action="{{ route('admin.games.destroy', $game) }}"
                              onsubmit="return confirm('Hapus game ini beserta semua produknya?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada game.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
