@extends('layouts.app')

@section('title', 'Dashboard Admin - Pan Store')

@section('content')
    <div class="head">
        <h1>Dashboard Admin</h1>
        <div>
            <a class="btn" href="{{ route('admin.orders.index') }}">Pesanan</a>
            <a class="btn light" href="{{ route('admin.games.index') }}">Game</a>
            <a class="btn light" href="{{ route('admin.products.index') }}">Produk</a>
        </div>
    </div>

    <p>Halo, {{ auth()->user()->name }}. Ringkasan pesanan:</p>

    <div class="stats">
        @foreach ($labels as $kode => $label)
            <a class="stat" href="{{ route('admin.orders.index', ['status' => $kode]) }}">
                <strong>{{ $jumlah[$kode] ?? 0 }}</strong>
                {{ $label }}
            </a>
        @endforeach
    </div>

    <p class="hint">"Sudah dibayar" dan "Sedang diproses" adalah pesanan yang perlu ditangani.</p>
@endsection
