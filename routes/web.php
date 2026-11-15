<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GameController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\ApiGamesWebhookController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Owner\ActivityController;
use App\Http\Controllers\Owner\DashboardController as OwnerDashboardController;
use App\Http\Controllers\Owner\ReportController;
use App\Http\Controllers\Owner\UserController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TokoVoucherWebhookController;
use Illuminate\Support\Facades\Route;

// ---------- Halaman pelanggan (tanpa login) ----------
Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/game/{game:slug}', [CatalogController::class, 'show'])->name('catalog.show');

Route::post('/game/{game:slug}/cek-id', [CheckoutController::class, 'cekId'])
    ->middleware('throttle:cek-id')
    ->name('checkout.cek-id');

Route::post('/game/{game:slug}/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:checkout')
    ->name('checkout.store');

Route::get('/pesanan/{order_code}', [CheckoutController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('order.show');

// ---------- Notifikasi pembayaran dari Midtrans ----------
// Dikirim oleh server Midtrans, jadi tanpa login dan dikecualikan dari CSRF di bootstrap/app.php.
// Keamanannya dijaga oleh pengecekan signature di MidtransNotificationController.
Route::post('/midtrans/notification', MidtransNotificationController::class)
    ->name('midtrans.notification');

// ---------- Laporan status top up dari APIGames ----------
// Dikirim oleh server APIGames, jadi tanpa login dan dikecualikan dari CSRF di bootstrap/app.php.
// Keamanannya dijaga oleh header X-Apigames-Authorization di ApiGamesWebhookController.
Route::post('/apigames/webhook', ApiGamesWebhookController::class)
    ->name('apigames.webhook');

// ---------- Laporan status top up dari TokoVoucher ----------
// Dikirim oleh server TokoVoucher (POST atau GET), jadi tanpa login dan dikecualikan dari CSRF di bootstrap/app.php.
// Keamanannya dijaga oleh header X-TokoVoucher-Authorization di TokoVoucherWebhookController.
Route::match(['get', 'post'], '/tokovoucher/webhook', TokoVoucherWebhookController::class)
    ->name('tokovoucher.webhook');

// ---------- Masuk dan daftar (satu pintu untuk pelanggan, admin, dan owner) ----------
// Pendaftaran hanya membuat akun pelanggan. Akun admin/owner dibuat owner lewat menu Akun.
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login');

    Route::get('/daftar', [RegisterController::class, 'showForm'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'register'])->middleware('throttle:register');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware(['auth', 'audit'])
    ->name('logout');

// ---------- Profil: semua akun yang login (ubah nama dan ganti password sendiri) ----------
Route::middleware(['auth', 'audit'])->group(function () {
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'updateName'])->name('profile.name');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:6,1')
        ->name('profile.password');
});

// ---------- Riwayat top up pelanggan ----------
Route::get('/riwayat', [CustomerOrderController::class, 'index'])
    ->middleware(['auth', 'role:customer'])
    ->name('customer.orders');

// ---------- Modul Admin: admin dan owner (owner boleh ikut memproses pesanan) ----------
Route::middleware(['auth', 'role:admin,owner', 'audit'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::resource('games', GameController::class)->except('show');
        Route::resource('products', ProductController::class)->except('show');

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('orders/{order}/cek-midtrans', [OrderController::class, 'cekMidtrans'])->name('orders.cek-midtrans');
        Route::post('orders/{order}/cek-apigames', [OrderController::class, 'cekApigames'])->name('orders.cek-apigames');
        Route::post('orders/{order}/kirim-topup', [OrderController::class, 'kirimTopup'])->name('orders.kirim-topup');
    });

// ---------- Modul Owner: khusus owner ----------
Route::middleware(['auth', 'role:owner', 'audit'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {
        Route::get('/', OwnerDashboardController::class)->name('dashboard');

        Route::get('laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('laporan/{tahun}/{bulan}', [ReportController::class, 'month'])
            ->whereNumber(['tahun', 'bulan'])
            ->name('reports.month');
        Route::get('laporan/{tahun}/{bulan}/csv', [ReportController::class, 'csv'])
            ->whereNumber(['tahun', 'bulan'])
            ->name('reports.csv');

        Route::get('aktivitas', [ActivityController::class, 'index'])->name('activity.index');

        // Kelola akun admin dan owner (tanpa hapus, cukup dinonaktifkan)
        Route::resource('akun', UserController::class)
            ->except(['show', 'destroy'])
            ->parameters(['akun' => 'user'])
            ->names('users');
    });
