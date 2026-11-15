@extends('layouts.app')

@section('title', ($user->exists ? 'Edit' : 'Tambah').' Akun - Pan Store')

@section('content')
    <div class="card">
        <h1>{{ $user->exists ? 'Edit Akun' : 'Tambah Akun' }}</h1>

        @if ($errors->any())
            <div class="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST"
              action="{{ $user->exists ? route('owner.users.update', $user) : route('owner.users.store') }}"
              autocomplete="off">
            @csrf
            @if ($user->exists)
                @method('PUT')
            @endif

            <label for="name">Nama</label>
            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="100">

            <label for="email">Email (dipakai untuk masuk)</label>
            <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255">

            <label for="role">Peran</label>
            @if ($diriSendiri)
                {{-- Peran akun sendiri tidak bisa diubah. Nilai ini juga diabaikan di controller. --}}
                <input type="hidden" name="role" value="{{ $user->role }}">
                <input id="role" type="text" value="{{ $peran[$user->role] ?? $user->role }}" disabled>
                <div class="hint">Kamu tidak bisa mengubah peran akunmu sendiri.</div>
            @else
                <select id="role" name="role" required>
                    @foreach ($peran as $kode => $label)
                        <option value="{{ $kode }}" @selected(old('role', $user->role) === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="hint">Owner bisa melihat laporan keuangan dan mengelola akun. Admin hanya mengurus game, produk, dan pesanan.</div>
            @endif

            <label for="password">{{ $user->exists ? 'Password baru' : 'Password' }}</label>
            <input id="password" type="password" name="password" minlength="8" maxlength="100"
                   autocomplete="new-password" @required(! $user->exists)>
            <div class="hint">
                Minimal 8 karakter.
                @if ($user->exists)
                    Kosongkan kalau tidak ingin mengganti password.
                @endif
            </div>

            <label for="password_confirmation">Ulangi password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" maxlength="100"
                   autocomplete="new-password" @required(! $user->exists)>

            @if ($diriSendiri)
                <input type="hidden" name="is_active" value="1">
            @else
                <label class="check">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                    Aktif (boleh masuk)
                </label>
            @endif

            <br>
            <button type="submit">Simpan</button>
            <a class="btn light" href="{{ route('owner.users.index') }}">Batal</a>
        </form>
    </div>
@endsection