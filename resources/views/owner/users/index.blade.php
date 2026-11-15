@extends('layouts.app')

@section('title', 'Akun Pengguna - Pan Store')

@section('content')
    <div class="head">
        <h1>Akun Admin &amp; Owner</h1>
        <a class="btn" href="{{ route('owner.users.create') }}">+ Tambah Akun</a>
    </div>

    <p class="hint">
        Hanya akun admin dan owner yang tampil di sini. Akun pelanggan dibuat sendiri lewat halaman Daftar.
        Akun tidak bisa dihapus supaya riwayat pesanan dan jejak aktivitas tetap utuh.
        Nonaktifkan akun admin yang sudah tidak bekerja, nanti dia tidak bisa masuk lagi.
    </p>

    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Status</th>
                    <th>Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td>
                        {{ $u->name }}
                        @if ($u->is($saya))
                            <span class="hint">(kamu)</span>
                        @endif
                    </td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $peran[$u->role] ?? $u->role }}</td>
                    <td>
                        <span class="badge {{ $u->is_active ? '' : 'off' }}">
                            {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>{{ $u->created_at?->format('d/m/Y') ?? '-' }}</td>
                    <td><a class="btn light" href="{{ route('owner.users.edit', $u) }}">Edit</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
