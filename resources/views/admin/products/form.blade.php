@extends('layouts.app')

@section('title', ($product->exists ? 'Edit' : 'Tambah').' Produk - Pan Store')

@section('content')
    <div class="card">
        <h1>{{ $product->exists ? 'Edit Produk' : 'Tambah Produk' }}</h1>

        @if ($errors->any())
            <div class="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST"
              action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
            @csrf
            @if ($product->exists)
                @method('PUT')
            @endif

            <label for="game_id">Game</label>
            <select id="game_id" name="game_id" required>
                <option value="">Pilih game</option>
                @foreach ($games as $g)
                    <option value="{{ $g->id }}" @selected((int) old('game_id', $product->game_id) === $g->id)>{{ $g->name }}</option>
                @endforeach
            </select>

            <label for="name">Nama produk</label>
            <input id="name" type="text" name="name" value="{{ old('name', $product->name) }}" required maxlength="100" placeholder="contoh: 86 Diamonds">

            <label for="sku">Kode produk (SKU)</label>
            <input id="sku" type="text" name="sku" value="{{ old('sku', $product->sku) }}" required maxlength="100" placeholder="contoh: MLBB86">
            <div class="hint">Samakan persis dengan kode produk di TokoVoucher (kolom kode di menu Produk).</div>

            <label for="cost_price">Harga modal (Rp)</label>
            <input id="cost_price" type="number" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}" required min="0">
            <div class="hint">Isi dengan "Harga kamu" di TokoVoucher.</div>

            <label for="price">Harga jual (Rp)</label>
            <input id="price" type="number" name="price" value="{{ old('price', $product->price) }}" required min="0">
            <div class="hint">Tidak boleh lebih rendah dari harga modal.</div>

            <label class="check">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))>
                Aktif (tampil di katalog)
            </label>

            <br>
            <button type="submit">Simpan</button>
            <a class="btn light" href="{{ route('admin.products.index', $product->game_id ? ['game' => $product->game_id] : []) }}">Batal</a>
        </form>
    </div>
@endsection
