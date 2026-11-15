@extends('layouts.app')

@section('title', 'Pesanan '.$order->order_code.' - Pan Store')

@section('content')
    @php
        $labels = [
            'pending' => 'Menunggu pembayaran',
            'paid' => 'Pembayaran diterima',
            'processing' => 'Sedang diproses',
            'success' => 'Berhasil',
            'failed' => 'Gagal',
            'expired' => 'Kedaluwarsa',
        ];
        $kelas = [
            'pending' => 'wait',
            'paid' => 'wait',
            'processing' => 'wait',
            'success' => '',
            'failed' => 'bad',
            'expired' => 'off',
        ];
        $pembayaran = $order->payments->where('method', 'midtrans')->last();
        $linkBayar = $pembayaran?->payload['snap']['redirect_url'] ?? null;
        $belumSelesai = in_array($order->status, ['pending', 'paid', 'processing'], true);
    @endphp

    <div class="card mid">
        <h1>Pesanan {{ $order->order_code }}</h1>
        <p>Status: <span class="badge {{ $kelas[$order->status] ?? 'off' }}">{{ $labels[$order->status] ?? $order->status }}</span></p>

        <dl class="detail">
            <dt>Game</dt>
            <dd>{{ $order->game->name }}</dd>

            <dt>Produk</dt>
            <dd>{{ $order->product_name }}</dd>

            <dt>User ID</dt>
            <dd>{{ $order->game_user_id }}@if ($order->game_server_id) ({{ $order->game_server_id }})@endif</dd>

            @if ($order->nickname)
                <dt>Nickname</dt>
                <dd>{{ $order->nickname }}</dd>
            @endif

            <dt>Total</dt>
            <dd><strong>Rp {{ number_format($order->price, 0, ',', '.') }}</strong></dd>
        </dl>

        @if ($order->status === 'pending')
            <div class="box">
                @if ($linkBayar)
                    <p><a class="btn" href="{{ $linkBayar }}">Bayar sekarang</a></p>
                    <p class="hint">
                        Pilih metode pembayaran (QRIS, virtual account, atau e-wallet) di halaman Midtrans.
                        Bayar dalam {{ config('panstore.midtrans.expiry_minutes') }} menit, setelah itu pesanan kedaluwarsa otomatis.
                    </p>
                @else
                    <p>Link pembayaran tidak tersedia. Silakan buat pesanan baru.</p>
                @endif
            </div>
        @elseif ($order->status === 'paid')
            <div class="box">Pembayaran sudah kami terima. Top up akan segera diproses.</div>
        @elseif ($order->status === 'processing')
            <div class="box">Top up sedang diproses. Halaman ini akan memperbarui statusnya otomatis.</div>
        @elseif ($order->status === 'success')
            <div class="box">Top up berhasil. Silakan cek akun gamemu.</div>
        @elseif ($order->status === 'expired')
            <div class="box">Waktu pembayaran habis. Silakan buat pesanan baru.</div>
        @elseif ($order->status === 'failed')
            <div class="box">Pesanan gagal. Kalau kamu sudah membayar, hubungi admin dengan menyebutkan kode pesanan ini.</div>
        @endif

        <p class="hint">Simpan kode pesanan ini untuk mengecek status pesananmu lewat halaman ini.</p>
        <p><a class="btn light" href="{{ route('catalog.index') }}">Kembali ke katalog</a></p>
    </div>

    @if ($belumSelesai)
        <script>
            // Muat ulang tiap 20 detik supaya status terbaru tampil tanpa menekan refresh
            setTimeout(function () { location.reload(); }, 20000);
        </script>
    @endif
@endsection
