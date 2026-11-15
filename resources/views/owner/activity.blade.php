@extends('layouts.app')

@section('title', 'Aktivitas Admin - Pan Store')

@section('content')
    <div class="head">
        <h1>Aktivitas Admin</h1>
        <a class="btn light" href="{{ route('owner.dashboard') }}">&larr; Kembali</a>
    </div>

    <h3>Pesanan yang ditangani</h3>
    <p class="hint">Dihitung dari pesanan yang statusnya diubah manual oleh orangnya. Top up otomatis lewat APIGames tidak dihitung.</p>
    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Peran</th>
                    <th class="num">Ditangani</th>
                    <th class="num">Berhasil</th>
                    <th class="num">Gagal</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($ringkasan as $r)
                <tr>
                    <td>{{ $r->name }}</td>
                    <td>{{ $r->role }}</td>
                    <td class="num">{{ $r->total }}</td>
                    <td class="num">{{ (int) $r->berhasil }}</td>
                    <td class="num">{{ (int) $r->gagal }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada pesanan yang ditangani manual.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <h3>Jejak aktivitas terbaru</h3>
    <p class="hint">Setiap aksi yang mengubah data oleh admin dan owner. Isi form (termasuk password) tidak dicatat. Maksimal 200 terbaru.</p>
    <div class="scroll">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Siapa</th>
                    <th>Aksi</th>
                    <th>Metode</th>
                    <th>Alamat</th>
                    <th>Hasil</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($log as $l)
                <tr>
                    <td>{{ $l->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $l->user?->name ?? '-' }}</td>
                    <td>{{ $l->action }}</td>
                    <td>{{ $l->method }}</td>
                    <td>{{ $l->url }}</td>
                    <td>{{ $l->description }}</td>
                    <td>{{ $l->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="7">Belum ada aktivitas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
