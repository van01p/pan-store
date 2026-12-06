<?php

return [

    /*
    | Cara mengecek ID game pelanggan:
    |   'fake'        = hanya untuk uji coba (cuma cek format angka, TIDAK benar-benar cek ke game)
    |   'tokovoucher' = cek lewat produk cek ID TokoVoucher (CEKML, CEKFF), sekitar Rp5 per cek
    |   'apigames'    = cek lewat API APIGames (butuh APIGAMES_MERCHANT_ID dan APIGAMES_SECRET_KEY di .env)
    */
    'id_checker' => env('ID_CHECKER', 'fake'),

    /*
    | true = alasan gagal cek ID (pesan dari TokoVoucher, tanpa data rahasia) ikut ditampilkan di halaman game.
    | Hanya untuk mencari tahu kenapa cek ID gagal. Setelah ketemu, kembalikan ke false.
    */
    'id_check_debug' => (bool) env('ID_CHECK_DEBUG', false),

    /*
    | Cara memproses top up setelah pesanan dibayar:
    |   'manual'      = admin/owner memproses sendiri lalu menandai status di panel (bawaan, aman)
    |   'tokovoucher' = web otomatis mengirim top up ke TokoVoucher. SETIAP TRANSAKSI MEMAKAI SALDO ASLI.
    |   'apigames'    = sama, lewat APIGames (tidak dipakai lagi)
    */
    'topup_mode' => env('TOPUP_MODE', 'manual'),

    'tokovoucher' => [
        'base_url' => 'https://api.tokovoucher.net',

        // Dari member.tokovoucher.net (menu Integrasi API). JANGAN ditulis di sini, isi lewat .env
        'member_code' => env('TOKOVOUCHER_MEMBER_CODE'),
        'secret' => env('TOKOVOUCHER_SECRET'),

        // Opsional: batasi webhook hanya dari IP TokoVoucher, pisahkan dengan koma.
        // IP yang tertera di dokumentasi TokoVoucher: 188.166.243.56
        'webhook_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('TOKOVOUCHER_WEBHOOK_IPS', ''))))),

        // slug game di Pan Store => kode produk cek ID di TokoVoucher
        'cek_id_codes' => [
            'mobile-legends' => 'CEKML',
            'free-fire' => 'CEKFF',
        ],
    ],

    'apigames' => [
        'base_url' => 'https://v1.apigames.id',

        // Ambil dari member.apigames.id > Pengaturan > Secret Key. JANGAN ditulis di sini, isi lewat .env
        'merchant_id' => env('APIGAMES_MERCHANT_ID'),
        'secret_key' => env('APIGAMES_SECRET_KEY'),

        // Opsional: batasi webhook hanya dari IP APIGames, pisahkan dengan koma.
        // IP yang tertera di dokumentasi APIGames: 157.245.207.5. Kosongkan kalau memakai terowongan (ngrok) saat uji coba.
        'webhook_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('APIGAMES_WEBHOOK_IPS', ''))))),

        // Cara mengirim Server/Zone ID Mobile Legends ke cek username APIGames. Dokumentasi tidak menjelaskannya,
        // jadi dicoba satu per satu: none, paren, concat, pipe, space, zone_id, server_id
        'ml_zone_format' => env('APIGAMES_ML_ZONE_FORMAT', 'none'),

        // slug game di Pan Store => kode game di APIGames (untuk cek username)
        'game_codes' => [
            'mobile-legends' => 'mobilelegend',
            'free-fire' => 'freefire',
        ],
    ],

    'midtrans' => [
        // false = Sandbox (uji coba), true = Production (uang sungguhan)
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),

        // Dari dashboard Midtrans > Settings > Access Keys. JANGAN ditulis di sini, isi lewat .env
        'server_key' => env('MIDTRANS_SERVER_KEY'),

        // Dashboard Midtrans versi baru: "Signature Secret Key" di halaman Access Keys.
        // Dipakai untuk memeriksa keaslian notifikasi. Kosongkan kalau dashboard-mu tidak punya kunci ini.
        'signature_key' => env('MIDTRANS_SIGNATURE_KEY'),

        // Batas waktu bayar. Lewat dari ini pesanan otomatis kedaluwarsa.
        'expiry_minutes' => (int) env('MIDTRANS_EXPIRY_MINUTES', 60),
    ],

];