@extends('layouts.app')

@section('title', 'Profil - Pan Store')

@section('content')
    @php
        $peran = ['owner' => 'Owner', 'admin' => 'Admin', 'customer' => 'Pelanggan'];
    @endphp

    <div class="card mid">
        <h1>Profil</h1>

        @if ($errors->any())
            <div class="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('profile.name') }}">
            @csrf
            @method('PUT')

            <label for="name">Nama</label>
            <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="100">

            <label for="email">Email</label>
            <input id="email" type="email" value="{{ $user->email }}" disabled>
            <div class="hint">Email dipakai untuk masuk dan tidak bisa diubah di sini.</div>

            <label for="peran">Peran</label>
            <input id="peran" type="text" value="{{ $peran[$user->role] ?? $user->role }}" disabled>

            <p><button type="submit">Simpan nama</button></p>
        </form>
    </div>

    <br>

    <div class="card mid">
        <h2 style="margin-top: 0;">Ganti Password</h2>

        @if ($errors->password->any())
            <div class="alert">
                @foreach ($errors->password->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('profile.password') }}" autocomplete="off">
            @csrf
            @method('PUT')

            <label for="current_password">Password lama</label>
            <input id="current_password" type="password" name="current_password" required autocomplete="current-password">

            <label for="password">Password baru</label>
            <input id="password" type="password" name="password" required minlength="8" maxlength="100" autocomplete="new-password">
            <div class="hint">Minimal 8 karakter.</div>

            <label for="password_confirmation">Ulangi password baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required maxlength="100" autocomplete="new-password">

            <p><button type="submit">Ganti password</button></p>
        </form>
    </div>
@endsection
