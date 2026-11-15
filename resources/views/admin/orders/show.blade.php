@extends('layouts.app')

@section('title', 'Pesanan '.$order->order_code.' - Pan Store')

@section('content')
    @php
        $bayar = $order->payments->where('method', 'midtrans')->last();
        $jenisBayar = $bayar?->payload['notification']['payment_type'] ?? null;
        $untung = $order->price - $order->cost_price;
        $rp = fn ($angka) => 'Rp '.number_format($angka, 0, ',', '.');
    @endphp

    <div class="head">
        <h1>Pesanan {{ $order->order_code }}</h1>
        <a class="btn light" href="{{ route('admin.orders.index') }}">&larr; Kembali</a>
    </div>

    @if ($errors->any())
        <div class="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card wide">
        <p>Status: <span class="badge {{ $badge[$order->status] ?? 'off' }}">{{ $labels[$order->status] ?? $order->status }}</span></p>

        <dl class="detail">
            <dt>Dipesan</dt>
            <dd>{{ $order->created_at->format('d/m/Y H:i') }}</dd>

            <dt>Game</dt>
            <dd>{{ $order->game->name }}</dd>

            <dt>Produk</dt>
            <dd>{{ $order->product_name }} ({{ $order->product->sku }})</dd>

            <dt>User ID</dt>
            <dd>{{ $order->game_user_id }}</dd>

            @if ($order->game_server_id)
                <dt>Server ID</dt>
                <dd>{{ $order->game_server_id }}</dd>
            @endif

            @if ($order->nickname)
                <dt>Nickname</dt>
                <dd>{{ $order->nickname }}</dd>
            @endif

            <dt>Akun pelanggan</dt>
            <dd>{{ $order->user ? $order->user->name.' ('.$order->user->email.')' : 'Tamu (tanpa akun)' }}</dd>

            @if ($order->customer_contact)
                <dt>Kontak</dt>
                <dd>{{ $order->customer_contact }}</dd>
            @endif

            <dt>Harga jual</dt>
            <dd>{{ $rp($order->price) }}</dd>

            <dt>Modal</dt>
            <dd>{{ $rp($order->cost_price) }}</dd>

            <dt>Untung</dt>
            <dd>{{ $rp($untung) }}</dd>

            <dt>Ditangani oleh</dt>
            <dd>{{ $order->handler?->name ?? '-' }}</dd>

            @if ($order->paid_at)
                <dt>Dibayar</dt>
                <dd>{{ $order->paid_at->format('d/m/Y H:i') }}</dd>
            @endif

            @if ($order->completed_at)
                <dt>Selesai</dt>
                <dd>{{ $order->completed_at->format('d/m/Y H:i') }}</dd>
            @endif
        </dl>
    </div>

    <br>

    <div class="card wide">
        <h3>Pembayaran (Midtrans)</h3>
        @if ($bayar)
            <dl class="detail">
                <dt>Status bayar</dt>
                <dd>{{ $bayar->status }}</dd>

                <dt>ID transaksi</dt>
                <dd>{{ $bayar->reference ?? '-' }}</dd>

                <dt>Metode</dt>
                <dd>{{ $jenisBayar ?? '-' }}</dd>
            </dl>
        @else
            <p>Belum ada data pembayaran.</p>
        @endif

        @if ($order->status === 'pending')
            <form method="POST" action="{{ route('admin.orders.cek-midtrans', $order) }}">
                @csrf
                <button type="submit">Cek status ke Midtrans</button>
            </form>
            <p class="hint">Dipakai kalau pelanggan bilang sudah membayar tapi status belum berubah.</p>
        @endif
    </div>

    <br>

    <div class="card wide">
        @php
            $labelTopup = [
                'sending' => 'Mengirim',
                'pending' => 'Pending',
                'processing' => 'Diproses',
                'success' => 'Sukses',
                'failed' => 'Gagal',
                'partial' => 'Sukses sebagian (cek manual)',
                'review' => 'Validasi provider (cek manual)',
            ];
            $modeOtomatis = config('panstore.topup_mode') !== 'manual';
            $namaPenyedia = config('panstore.topup_mode') === 'apigames' ? 'APIGames' : 'TokoVoucher';
            $adaTopupBerjalan = $order->topups
                ->whereIn('status', ['sending', 'pending', 'processing', 'partial', 'review'])
                ->isNotEmpty();
        @endphp

        <h3>Top up ({{ $namaPenyedia }})</h3>

        @unless ($modeOtomatis)
            <p class="hint">Mode manual: proses top up sendiri (misalnya lewat member.tokovoucher.net), lalu tandai statusnya di bawah.</p>
        @endunless

        @if ($order->topups->isEmpty())
            <p>Belum ada percobaan top up.</p>
        @else
            <div class="scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Ref ID</th>
                            <th>Status</th>
                            <th>ID transaksi</th>
                            <th>SN</th>
                            <th>Pesan</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($order->topups->sortByDesc('id') as $t)
                        <tr>
                            <td>{{ $t->updated_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $t->ref_id }}</td>
                            <td>{{ $labelTopup[$t->status] ?? $t->status }}</td>
                            <td>{{ $t->trx_id ?? '-' }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($t->sn ?? '-', 40) }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($t->message ?? '-', 60) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <br>
            <form class="inline" method="POST" action="{{ route('admin.orders.cek-apigames', $order) }}">
                @csrf
                <button type="submit">Cek status top up</button>
            </form>
        @endif

        @if ($modeOtomatis && $order->status === 'processing' && ! $adaTopupBerjalan)
            <p class="hint">Pesanan ini ditandai diproses manual. Kalau ingin mengirim ulang lewat {{ $namaPenyedia }}, tandai Gagal dulu.</p>
        @endif

        @if ($modeOtomatis && in_array($order->status, ['paid', 'failed'], true))
            <form class="inline" method="POST" action="{{ route('admin.orders.kirim-topup', $order) }}"
                  onsubmit="return confirm('Kirim top up ke {{ $namaPenyedia }}? Saldo {{ $namaPenyedia }} akan terpakai.')">
                @csrf
                <button class="btn danger" type="submit">{{ $order->topups->isEmpty() ? 'Kirim top up sekarang' : 'Kirim ulang top up' }}</button>
            </form>
        @endif
    </div>

    <br>

    <div class="card wide">
        <h3>Ubah status pesanan</h3>

        @if (count($next) > 0)
            <form method="POST" action="{{ route('admin.orders.status', $order) }}">
                @csrf

                <label for="status">Status baru</label>
                <select id="status" name="status" required>
                    @foreach ($next as $s)
                        <option value="{{ $s }}" @selected(old('status') === $s)>{{ $labels[$s] }}</option>
                    @endforeach
                </select>

                <label for="note">Catatan (wajib kalau Gagal)</label>
                <input id="note" type="text" name="note" value="{{ old('note') }}" maxlength="500">

                <p><button type="submit">Simpan</button></p>
            </form>

            @if ($order->status === 'paid' || $order->status === 'processing')
                <p class="hint">@if ($modeOtomatis) Top up dikirim otomatis. Ubah manual hanya kalau perlu. @else Proses top up sendiri, lalu tandai Berhasil di sini. @endif</p>
            @endif

            @if ($order->status === 'failed')
                <p class="hint">Kalau pelanggan sudah membayar, lakukan refund lewat dashboard Midtrans.</p>
            @endif
        @elseif ($order->status === 'pending')
            <p>Menunggu pembayaran. Status baru bisa diubah setelah pembayaran diterima.</p>
        @else
            <p>Pesanan ini sudah selesai dan statusnya tidak bisa diubah lagi.</p>
        @endif
    </div>

    @if ($order->note)
        <br>
        <div class="card wide">
            <h3>Catatan</h3>
            <pre class="note">{{ $order->note }}</pre>
        </div>
    @endif
@endsection
