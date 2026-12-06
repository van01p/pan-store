@extends('layouts.app')

@section('title', 'Top Up '.$game->name.' - Pan Store')

@section('content')
    @php
        // Item spesial (pass/bundle, termasuk Weekly Diamond Pass) dipisah dari diamond biasa
        [$spesial, $diamond] = $products->partition(fn ($p) => preg_match('/pass|bundle/i', $p->name) === 1);
        $spesial = $spesial->sortBy(fn ($p) => match (true) {
            str_contains(strtolower($p->name), 'weekly diamond pass') => 0,
            str_contains(strtolower($p->name), 'weekly elite bundle') => 1,
            str_contains(strtolower($p->name), 'twilight pass') => 2,
            default => 99,
        });
        $rp = fn ($angka) => 'Rp '.number_format($angka, 0, ',', '.');
    @endphp

    <style>
        main { padding-bottom: 140px; }
        .langkah { background: #fff; border: 1px solid var(--garis); border-radius: 16px; margin-bottom: 20px; overflow: hidden; box-shadow: var(--bayangan); }
        .langkah-judul { display: flex; align-items: center; gap: 14px; padding: 14px 18px; background: var(--gradien-lembut); border-bottom: 1px solid var(--garis); font-weight: 600; }
        .langkah-nomor { width: 32px; height: 32px; border-radius: 10px; background: var(--gradien); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0; }
        .langkah-isi { padding: 18px; }
        .dua-kolom { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .dua-kolom label { margin-top: 0; }
        @media (max-width: 560px) { .dua-kolom { grid-template-columns: 1fr; } }
        .status-id { margin-top: 14px; padding: 10px 14px; border-radius: 10px; font-size: 14px; display: none; }
        .status-id.tampil { display: block; }
        .status-id.cek { background: var(--perak); color: var(--teks-lembut); }
        .status-id.valid { background: #e8f6ee; color: #14532d; }
        .status-id.salah { background: #fdecec; color: #9b1c1c; }
        .subjudul { margin: 4px 0 12px; font-size: 15px; font-weight: 600; }
        .produk { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; margin-bottom: 18px; }
        .produk .option strong { display: block; font-size: 14px; margin-bottom: 6px; }
        .produk .harga { font-weight: 700; font-size: 16px; color: var(--biru); }

        .bar-bawah { position: fixed; left: 0; right: 0; bottom: 0; z-index: 20; background: rgba(255, 255, 255, .95); backdrop-filter: blur(8px);
                     border-top: 1px solid var(--garis); box-shadow: 0 -6px 20px rgba(80, 120, 170, .10); }
        .bar-bawah-isi { max-width: 1040px; margin: 0 auto; padding: 12px 16px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .bar-ringkas { flex: 1; min-width: 200px; font-size: 14px; }
        .bar-ringkas .total { font-size: 20px; font-weight: 700; color: var(--biru); }
        .bar-bawah button { padding: 12px 22px; font-size: 15px; }
        #pesan-bar { width: 100%; margin: 0; }

        dialog.konfirmasi { border: 1px solid var(--garis); border-radius: 18px; padding: 0; width: min(440px, calc(100% - 32px)); box-shadow: 0 20px 50px rgba(40, 60, 100, .25); color: var(--teks); }
        dialog.konfirmasi::backdrop { background: rgba(38, 50, 74, .45); }
        .dialog-judul { padding: 18px 22px; background: var(--gradien-lembut); border-bottom: 1px solid var(--garis); font-weight: 700; font-size: 18px; }
        .dialog-isi { padding: 6px 22px 4px; }
        .dialog-isi .total { font-size: 20px; font-weight: 700; color: var(--biru); }
        .dialog-aksi { display: flex; justify-content: flex-end; gap: 10px; padding: 16px 22px 20px; }
    </style>

    <div class="head">
        <h1>{{ $game->name }}</h1>
    </div>

    @if ($errors->any())
        <div class="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if ($products->isEmpty())
        <div class="card wide"><p>Belum ada produk yang tersedia untuk game ini.</p></div>
    @else
        <form id="form-order" method="POST" action="{{ route('checkout.store', ['game' => $game->slug]) }}">
            @csrf

            {{-- 1. Data akun --}}
            <section class="langkah">
                <div class="langkah-judul"><span class="langkah-nomor">1</span> Masukkan Data Akun</div>
                <div class="langkah-isi">
                    <div class="{{ $game->requires_server_id ? 'dua-kolom' : '' }}">
                        <div>
                            <label for="user_id">User ID</label>
                            <input id="user_id" type="text" name="user_id" value="{{ old('user_id') }}"
                                   inputmode="numeric" maxlength="50" autocomplete="off" placeholder="Masukkan User ID" required>
                        </div>
                        @if ($game->requires_server_id)
                            <div>
                                <label for="server_id">Server ID</label>
                                <input id="server_id" type="text" name="server_id" value="{{ old('server_id') }}"
                                       inputmode="numeric" maxlength="20" autocomplete="off" placeholder="Masukkan Server ID" required>
                            </div>
                        @endif
                    </div>
                    <div id="status-id" class="status-id" role="status" aria-live="polite"></div>
                </div>
            </section>

            {{-- 2. Pilih nominal (harga langsung terlihat) --}}
            <section class="langkah">
                <div class="langkah-judul"><span class="langkah-nomor">2</span> Pilih Nominal</div>
                <div class="langkah-isi">
                    @foreach ([['Item Spesial', $spesial], ['Diamonds', $diamond]] as [$judul, $daftar])
                        @if ($daftar->isNotEmpty())
                            <p class="subjudul">{{ $judul }}</p>
                            <div class="produk">
                                @foreach ($daftar as $p)
                                    <label class="option">
                                        <input type="radio" name="product_id" value="{{ $p->id }}"
                                               data-nama="{{ $p->name }}" data-harga="{{ $p->price }}"
                                               @checked((int) old('product_id') === $p->id) required>
                                        <strong>{{ $p->name }}</strong>
                                        <span class="harga">{{ $rp($p->price) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>

            {{-- 3. Kontak (opsional) --}}
            <section class="langkah">
                <div class="langkah-judul"><span class="langkah-nomor">3</span> Kontak (opsional)</div>
                <div class="langkah-isi">
                    <label for="customer_contact" style="margin-top: 0;">WhatsApp / email</label>
                    <input id="customer_contact" type="text" name="customer_contact"
                           value="{{ old('customer_contact', auth()->user()?->isCustomer() ? auth()->user()->email : '') }}" maxlength="100">
                    <div class="hint">Dipakai kalau kami perlu menghubungimu soal pesanan ini.</div>
                </div>
            </section>
        </form>

        {{-- Bar bawah: ringkasan dan total --}}
        <div class="bar-bawah">
            <div class="bar-bawah-isi">
                <div class="bar-ringkas">
                    <div id="ringkas-produk" class="hint" style="margin: 0;">Belum ada item yang dipilih.</div>
                    <div id="ringkas-total" class="total">Rp 0</div>
                </div>
                <button type="button" id="btn-pesan">Pesan Sekarang</button>
                <p id="pesan-bar" class="bad" role="status"></p>
            </div>
        </div>

        {{-- Pop-up konfirmasi --}}
        <dialog id="dialog-konfirmasi" class="konfirmasi">
            <div class="dialog-judul">Konfirmasi Pesanan</div>
            <div class="dialog-isi">
                <dl class="detail">
                    <dt>Nickname</dt>
                    <dd><strong id="k-nickname">-</strong></dd>

                    <dt>User ID</dt>
                    <dd id="k-id">-</dd>

                    <dt>Game</dt>
                    <dd>{{ $game->name }}</dd>

                    <dt>Item</dt>
                    <dd id="k-produk">-</dd>

                    <dt>Total</dt>
                    <dd><span id="k-total" class="total">-</span></dd>
                </dl>
                <p class="hint">Pastikan nickname sudah benar. Top up yang salah akun tidak bisa dibatalkan.</p>
            </div>
            <div class="dialog-aksi">
                <button type="button" class="btn light" id="btn-batal">Batal</button>
                <button type="button" id="btn-bayar">Pilih metode pembayaran</button>
            </div>
        </dialog>

        <script>
            (function () {
                const form = document.getElementById('form-order');
                const userId = document.getElementById('user_id');
                const serverId = document.getElementById('server_id'); // null kalau game tidak butuh Server ID
                const radios = form.querySelectorAll('input[name="product_id"]');
                const ringkasProduk = document.getElementById('ringkas-produk');
                const ringkasTotal = document.getElementById('ringkas-total');
                const pesanBar = document.getElementById('pesan-bar');
                const btnPesan = document.getElementById('btn-pesan');
                const dialog = document.getElementById('dialog-konfirmasi');
                const btnBayar = document.getElementById('btn-bayar');
                const url = @json(route('checkout.cek-id', ['game' => $game->slug]));
                const token = document.querySelector('meta[name="csrf-token"]').content;
                const rupiah = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');

                function terpilih() {
                    return form.querySelector('input[name="product_id"]:checked');
                }

                function perbaruiTotal() {
                    const p = terpilih();
                    ringkasProduk.textContent = p ? p.dataset.nama : 'Belum ada item yang dipilih.';
                    ringkasTotal.textContent = rupiah(p ? p.dataset.harga : 0);
                }

                function tampilPesan(teks) {
                    pesanBar.textContent = teks;
                }

                // ---- Verifikasi ID otomatis (sebelum tombol Pesan Sekarang ditekan) ----
                const statusId = document.getElementById('status-id');
                let terverifikasi = null; // {kunci, nickname} kalau ID yang sedang diisi sudah dicek valid
                let timerCek = null;
                let nomorCek = 0;

                const kunciId = () => userId.value.trim() + '|' + (serverId ? serverId.value.trim() : '');

                function setStatus(jenis, teks) {
                    statusId.className = 'status-id' + (jenis ? ' tampil ' + jenis : '');
                    statusId.textContent = teks || '';
                }

                // Hanya cek kalau ID kelihatan lengkap, supaya tidak membuang biaya cek di setiap ketikan
                function idKelihatanLengkap() {
                    if (!/^\d{5,12}$/.test(userId.value.trim())) return false;
                    return !serverId || /^\d{4,6}$/.test(serverId.value.trim());
                }

                async function cekIdOtomatis() {
                    const kunci = kunciId();
                    const nomor = ++nomorCek;
                    setStatus('cek', 'Memeriksa ID...');

                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                            body: JSON.stringify({ user_id: userId.value.trim(), server_id: serverId ? serverId.value.trim() : null }),
                        });
                        const data = await res.json().catch(() => ({}));

                        if (nomor !== nomorCek) return; // jawaban lama, ID sudah berubah lagi

                        if (res.ok && data.valid) {
                            terverifikasi = { kunci, nickname: data.nickname };
                            setStatus('valid', '\u2713 ID ditemukan. Nickname: ' + (data.nickname || '(tidak tersedia)'));
                        } else {
                            terverifikasi = null;
                            const pesan = data.errors
                                ? Object.values(data.errors)[0][0]
                                : (data.message || 'ID tidak valid atau tidak bisa diperiksa.');
                            setStatus('salah', pesan);
                        }
                    } catch (e) {
                        if (nomor !== nomorCek) return;
                        terverifikasi = null;
                        setStatus('salah', 'Gagal menghubungi server. Coba lagi.');
                    }
                }

                function jadwalkanCekId() {
                    clearTimeout(timerCek);
                    nomorCek++; // batalkan jawaban yang masih di jalan
                    terverifikasi = null;
                    tampilPesan('');

                    if (!idKelihatanLengkap()) {
                        setStatus('', '');
                        return;
                    }

                    setStatus('cek', 'Memeriksa ID...');
                    timerCek = setTimeout(cekIdOtomatis, 800);
                }

                radios.forEach((r) => r.addEventListener('change', () => { perbaruiTotal(); tampilPesan(''); }));
                [userId, serverId].filter(Boolean).forEach((el) => el.addEventListener('input', jadwalkanCekId));

                // Kalau halaman dimuat ulang dengan isian lama (misal setelah error), langsung cek lagi
                if (idKelihatanLengkap()) jadwalkanCekId();

                btnPesan.addEventListener('click', async function () {
                    const id = userId.value.trim();
                    const server = serverId ? serverId.value.trim() : '';
                    const p = terpilih();

                    if (id === '' || (serverId && server === '')) {
                        tampilPesan(serverId ? 'Isi User ID dan Server ID dulu.' : 'Isi User ID dulu.');
                        (id === '' ? userId : serverId).focus();
                        return;
                    }

                    if (!p) {
                        tampilPesan('Pilih nominal top up dulu.');
                        return;
                    }

                    tampilPesan('');

                    // ID ini sudah diverifikasi otomatis: langsung tampilkan konfirmasi
                    if (terverifikasi && terverifikasi.kunci === kunciId()) {
                        document.getElementById('k-nickname').textContent = terverifikasi.nickname || '(nickname tidak tersedia)';
                        document.getElementById('k-id').textContent = id + (server ? ' (' + server + ')' : '');
                        document.getElementById('k-produk').textContent = p.dataset.nama;
                        document.getElementById('k-total').textContent = rupiah(p.dataset.harga);
                        dialog.showModal();
                        return;
                    }

                    btnPesan.disabled = true;
                    btnPesan.textContent = 'Memeriksa ID...';

                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token,
                            },
                            body: JSON.stringify({ user_id: id, server_id: serverId ? server : null }),
                        });
                        const data = await res.json().catch(() => ({}));

                        if (res.ok && data.valid) {
                            document.getElementById('k-nickname').textContent = data.nickname || '(nickname tidak tersedia)';
                            document.getElementById('k-id').textContent = id + (server ? ' (' + server + ')' : '');
                            document.getElementById('k-produk').textContent = p.dataset.nama;
                            document.getElementById('k-total').textContent = rupiah(p.dataset.harga);
                            dialog.showModal();
                        } else {
                            const pesan = data.errors
                                ? Object.values(data.errors)[0][0]
                                : (data.message || 'ID tidak valid atau tidak bisa diperiksa.');
                            tampilPesan(pesan);
                        }
                    } catch (e) {
                        tampilPesan('Gagal menghubungi server. Coba lagi.');
                    }

                    btnPesan.disabled = false;
                    btnPesan.textContent = 'Pesan Sekarang';
                });

                document.getElementById('btn-batal').addEventListener('click', () => dialog.close());

                btnBayar.addEventListener('click', function () {
                    // Cegah klik dua kali (bisa membuat dua pesanan)
                    btnBayar.disabled = true;
                    btnBayar.textContent = 'Mengalihkan ke pembayaran...';
                    form.submit();
                });

                perbaruiTotal();
            })();
        </script>
    @endif
@endsection
