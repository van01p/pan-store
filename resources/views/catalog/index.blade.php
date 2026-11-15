@extends('layouts.app')

@section('title', 'Pan Store - Top Up Game')

@section('content')
    <div class="hero">
        <h1>Pan Store</h1>
        <p>Top up diamond game dengan cepat. Masukkan ID, pilih nominal, bayar lewat QRIS atau virtual account.</p>
    </div>

    <div class="head">
        <h2 style="margin: 0;">Pilih game</h2>
    </div>

    <div class="grid">
        @forelse ($games as $game)
            <a class="game-card" href="{{ route('catalog.show', ['game' => $game->slug]) }}">
                @if ($game->image)
                    <img class="cover" src="{{ asset('storage/'.$game->image) }}" alt="{{ $game->name }}">
                @else
                    <div class="cover">{{ mb_substr($game->name, 0, 1) }}</div>
                @endif
                <strong>{{ $game->name }}</strong>
            </a>
        @empty
            <p>Belum ada game yang tersedia.</p>
        @endforelse
    </div>

    @guest
        <p class="hint" style="margin-top: 24px;">
            Mau riwayat top up-mu tersimpan? <a href="{{ route('register') }}">Daftar akun sekarang</a>.
        </p>
    @endguest
@endsection