@extends('layouts.app')

@section('title', 'Masuk - Pan Store')

@section('content')
    <div class="card">
        <h1>Masuk</h1>

        @if ($errors->any())
            <div class="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <label for="email">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">

            <label for="password">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password">

            <label class="check">
                <input type="checkbox" name="remember"> Ingat saya
            </label>

            <br>
            <button type="submit">Masuk</button>
        </form>

        <p class="hint" style="margin-top: 16px;">
            Belum punya akun? <a href="{{ route('register') }}">Daftar</a>.
        </p>
    </div>
@endsection
