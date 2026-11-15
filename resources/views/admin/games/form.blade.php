@extends('layouts.app')

@section('title', ($game->exists ? 'Edit' : 'Tambah').' Game - Pan Store')

@section('content')
    <div class="card">
        <h1>{{ $game->exists ? 'Edit Game' : 'Tambah Game' }}</h1>

        @if ($errors->any())
            <div class="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST"
              action="{{ $game->exists ? route('admin.games.update', $game) : route('admin.games.store') }}"
              enctype="multipart/form-data">
            @csrf
            @if ($game->exists)
                @method('PUT')
            @endif

            <label for="name">Nama game</label>
            <input id="name" type="text" name="name" value="{{ old('name', $game->name) }}" required maxlength="100">

            <label for="image">Gambar (opsional, maks 2 MB)</label>
            @if ($game->image)
                <img class="thumb" src="{{ asset('storage/'.$game->image) }}" alt="{{ $game->name }}">
            @endif
            <input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp">

            <label class="check">
                <input type="hidden" name="requires_server_id" value="0">
                <input type="checkbox" name="requires_server_id" value="1" @checked(old('requires_server_id', $game->requires_server_id))>
                Butuh Server ID
            </label>

            <label class="check">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $game->is_active))>
                Aktif (tampil di katalog)
            </label>

            <br>
            <button type="submit">Simpan</button>
            <a class="btn light" href="{{ route('admin.games.index') }}">Batal</a>
        </form>
    </div>
@endsection
