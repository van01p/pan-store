<?php

namespace App\Providers;

use App\Services\ApiGamesService;
use App\Services\TokoVoucherService;
use App\Services\TopupProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Penyedia top up otomatis dipilih lewat TOPUP_MODE di .env.
        // "manual" tetap memakai TokoVoucher untuk tombol cek status di panel admin.
        $this->app->bind(TopupProvider::class, fn ($app) => match (config('panstore.topup_mode')) {
            'apigames' => $app->make(ApiGamesService::class),
            default => $app->make(TokoVoucherService::class),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Login: maksimal 5 percobaan per menit per kombinasi email + IP
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(Str::lower((string) $request->input('email')).'|'.$request->ip()));

        // Halaman pelanggan
        RateLimiter::for('cek-id', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        // Daftar akun pelanggan: maksimal 5 per jam per IP supaya tidak dipakai membuat akun massal
        RateLimiter::for('register', fn (Request $request) => Limit::perHour(5)->by($request->ip()));
    }
}
