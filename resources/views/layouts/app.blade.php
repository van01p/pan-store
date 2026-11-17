<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Pan Store')</title>
    <style>
        /* Tema: putih dominan, gradien biru es ke lavender, aksen perak */
        :root {
            --teks: #26324a;
            --teks-lembut: #5b6b82;
            --garis: #e1ebf5;
            --biru: #2b76aa;
            --ungu: #6a55b4;
            --es: #e6f2fb;
            --lavender: #efeafa;
            --perak: #f6f9fd;
            --gradien: linear-gradient(135deg, #2b76aa 0%, #6a55b4 100%);
            --gradien-lembut: linear-gradient(135deg, #ffffff 0%, #e6f2fb 55%, #efeafa 100%);
            --bayangan: 0 6px 20px rgba(80, 120, 170, .08);
        }

        * { box-sizing: border-box; }
        body {
            margin: 0; font-family: system-ui, sans-serif; color: var(--teks); min-height: 100vh;
            display: flex; flex-direction: column;
            background: linear-gradient(170deg, #ffffff 0%, #ffffff 35%, #f2f8fd 70%, #f4f0fb 100%) fixed;
        }
        a { color: var(--biru); }

        nav { display: flex; gap: 16px; align-items: center; padding: 12px 24px; flex-wrap: wrap;
              background: rgba(255, 255, 255, .85); backdrop-filter: blur(8px);
              border-bottom: 1px solid var(--garis); position: sticky; top: 0; z-index: 10; }
        nav .spacer { flex: 1; }
        nav a { color: var(--teks); text-decoration: none; }
        nav a:hover { color: var(--biru); }
        nav .brand { cursor: default; }
        nav a strong, nav .brand strong { font-size: 18px; background: var(--gradien); -webkit-background-clip: text; background-clip: text; color: transparent; }
        nav .btn { padding: 6px 14px; }

        main { flex: 1 0 auto; width: 100%; max-width: 1040px; margin: 32px auto; padding: 0 16px; }
        .card { background: #fff; border: 1px solid var(--garis); border-radius: 14px; padding: 24px; max-width: 420px; margin: 0 auto; box-shadow: var(--bayangan); }
        .mid { max-width: 640px; }
        .wide { max-width: none; }
        .head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
        .head h1 { margin: 0; }

        label { display: block; margin: 12px 0 4px; font-size: 14px; }
        input[type=text], input[type=number], input[type=email], input[type=password], input[type=file], select {
            width: 100%; padding: 10px; border: 1px solid #cfdcea; border-radius: 10px; background: #fff; color: var(--teks);
        }
        input:focus, select:focus { outline: none; border-color: var(--biru); box-shadow: 0 0 0 3px rgba(43, 118, 170, .15); }

        button, .btn { display: inline-block; padding: 9px 16px; border: 0; border-radius: 10px; background: var(--gradien);
                       color: #fff; cursor: pointer; text-decoration: none; font-size: 14px; box-shadow: 0 4px 12px rgba(106, 85, 180, .18); }
        button:hover, .btn:hover { filter: brightness(1.06); }
        nav .btn:not(.light), .btn:not(.light) { color: #fff; }
        button:disabled { opacity: .6; cursor: wait; }
        .btn.light { background: var(--perak); color: var(--teks); border: 1px solid var(--garis); box-shadow: none; }
        .btn.danger { background: #b91c1c; box-shadow: none; }

        .check { display: flex; gap: 8px; align-items: center; }
        .alert { background: #fdecec; color: #9b1c1c; padding: 10px; border-radius: 10px; margin-bottom: 12px; font-size: 14px; }
        .success { background: #e8f6ee; color: #14532d; padding: 10px; border-radius: 10px; margin-bottom: 12px; font-size: 14px; }
        .hint { font-size: 12px; color: var(--teks-lembut); margin-top: 4px; }
        .ok { font-size: 14px; color: #14532d; margin-top: 4px; }
        .bad { font-size: 14px; color: #9b1c1c; margin-top: 4px; }
        form.inline { display: inline; }

        .scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; background: #fff; border: 1px solid var(--garis); border-radius: 12px; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid var(--garis); font-size: 14px; white-space: nowrap; }
        th { background: var(--perak); }
        td.num, th.num { text-align: right; }

        .badge { padding: 2px 8px; border-radius: 999px; font-size: 12px; background: #e8f6ee; color: #14532d; }
        .badge.off { background: #eef1f5; color: #5b6b82; }
        .badge.wait { background: #fef3c7; color: #92400e; }
        .badge.bad { background: #fdecec; color: #9b1c1c; }
        .thumb { width: 40px; height: 40px; object-fit: cover; border-radius: 8px; background: var(--es); }

        /* Halaman pelanggan */
        .hero { background: var(--gradien-lembut); border: 1px solid var(--garis); border-radius: 18px; padding: 32px 28px; margin-bottom: 28px; box-shadow: var(--bayangan); }
        .hero h1 { margin: 0 0 8px; font-size: 32px; background: var(--gradien); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .hero p { margin: 0; color: var(--teks-lembut); }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 16px; }
        .game-card { display: block; background: #fff; border: 1px solid var(--garis); border-radius: 14px; padding: 16px; text-align: center;
                     text-decoration: none; color: inherit; box-shadow: var(--bayangan); transition: transform .15s, border-color .15s; }
        .game-card:hover { border-color: #a9c9e6; transform: translateY(-2px); }
        .cover { width: 100%; aspect-ratio: 1 / 1; object-fit: cover; border-radius: 12px; background: var(--gradien-lembut); margin-bottom: 10px;
                 display: flex; align-items: center; justify-content: center; font-size: 40px; color: #8aa6c4; }
        .options { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 10px; }
        .option { position: relative; display: block; margin: 0; border: 1px solid #cfdcea; border-radius: 12px; padding: 12px; cursor: pointer; background: #fff; }
        .option input { position: absolute; opacity: 0; pointer-events: none; }
        .option:has(input:checked) { border-color: var(--ungu); background: var(--lavender); box-shadow: 0 0 0 1px var(--ungu); }
        dl.detail { display: grid; grid-template-columns: max-content 1fr; gap: 6px 16px; margin: 16px 0; font-size: 14px; }
        dl.detail dt { color: var(--teks-lembut); }
        dl.detail dd { margin: 0; }
        .box { background: var(--gradien-lembut); border: 1px solid var(--garis); border-radius: 12px; padding: 14px; font-size: 14px; }

        /* Panel pesanan */
        .filters { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
        .filters select { width: auto; min-width: 180px; }
        .filters input[type=text] { width: 280px; max-width: 100%; }
        .stats { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 12px; }
        .stat { display: block; background: #fff; border: 1px solid var(--garis); border-radius: 14px; padding: 16px; color: inherit; text-decoration: none; font-size: 14px; box-shadow: var(--bayangan); }
        .stat:hover { border-color: #a9c9e6; }
        .stat strong { display: block; font-size: 28px; }
        .bar { background: var(--es); border-radius: 6px; height: 10px; }
        .bar span { display: block; height: 100%; background: var(--gradien); border-radius: 6px; }
        tfoot th { background: var(--perak); border-top: 2px solid #cfdcea; }
        h3 { margin: 24px 0 8px; }
        pre.note { white-space: pre-wrap; font-family: inherit; margin: 0; font-size: 14px; }
        .pagination { display: flex; gap: 6px; flex-wrap: wrap; list-style: none; padding: 0; margin: 16px 0; }
        .pagination a, .pagination span { display: inline-block; padding: 6px 10px; border: 1px solid var(--garis); border-radius: 8px; background: #fff; color: var(--teks); text-decoration: none; font-size: 14px; }

        /* Footer */
        footer.situs { background: rgba(255, 255, 255, .85); border-top: 1px solid var(--garis);
                       padding: 16px 24px; font-size: 14px; color: var(--teks-lembut); }
        footer.situs .isi { max-width: 1040px; margin: 0 auto; }
    </style>
</head>
<body>
<nav>
    @if (auth()->user()?->isCustomer())
        {{-- Pelanggan: nama toko hanya tulisan, ke halaman top up lewat menu "Top Up" --}}
        <span class="brand"><strong>Pan Store</strong></span>
    @else
        <a href="{{ route('catalog.index') }}"><strong>Pan Store</strong></a>
    @endif

    @guest
        {{-- Kanan atas: masuk dan daftar --}}
        <span class="spacer"></span>
        <a class="btn light" href="{{ route('login') }}">Masuk</a>
        <a class="btn" href="{{ route('register') }}">Daftar</a>
    @endguest

    @auth
        @if (auth()->user()->isCustomer())
            <a href="{{ route('catalog.index') }}">Top Up</a>
            <a href="{{ route('customer.orders') }}">Riwayat</a>
        @else
            @if (auth()->user()->isOwner())
                <a href="{{ route('owner.dashboard') }}">Owner</a>
                <a href="{{ route('owner.reports.index') }}">Laporan</a>
                <a href="{{ route('owner.activity.index') }}">Aktivitas</a>
                <a href="{{ route('owner.users.index') }}">Akun</a>
            @endif
            <a href="{{ route('admin.dashboard') }}">Admin</a>
            <a href="{{ route('admin.games.index') }}">Game</a>
            <a href="{{ route('admin.products.index') }}">Produk</a>
            <a href="{{ route('admin.orders.index') }}">Pesanan</a>
        @endif

        <span class="spacer"></span>
        <a href="{{ route('profile.edit') }}" title="Profil dan ganti password">{{ auth()->user()->name }}@unless (auth()->user()->isCustomer()) ({{ auth()->user()->role }})@endunless</a>
        <form class="inline" method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit">Keluar</button>
        </form>
    @endauth
</nav>
<main>
    @if (session('success'))
        <div class="success">{{ session('success') }}</div>
    @endif

    @if (session('error'))
        <div class="alert">{{ session('error') }}</div>
    @endif

    @if (session('info'))
        <div class="box" style="margin-bottom: 12px;">{{ session('info') }}</div>
    @endif

    @yield('content')
</main>
<footer class="situs">
    <div class="isi">&copy; {{ date('Y') }} Pan Store. All rights reserved.</div>
</footer>
</body>
</html>