@extends('layouts.app')

@section('title', 'Daftar - Pan Store')

@section('content')
    <div class="card">
        <h1>Daftar</h1>

        @if ($errors->any())
            <div class="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <label for="name">Nama</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name" autofocus>

            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email">

            <label for="password">Password</label>
            <input id="password" type="password" name="password" required minlength="8" maxlength="100" autocomplete="new-password">
            <div class="hint">Minimal 8 karakter.</div>

            <label for="password_confirmation">Ulangi password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required maxlength="100" autocomplete="new-password">

            <br>
            <button type="submit">Daftar</button>
        </form>

        <p class="hint" style="margin-top: 16px;">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>.</p>
    </div>
@endsection
