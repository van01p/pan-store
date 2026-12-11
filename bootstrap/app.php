<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\RecordAuditLog;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias middleware buatan kita (langkah 3)
        $middleware->alias([
            'role' => EnsureRole::class,
            'audit' => RecordAuditLog::class,
        ]);

        // Header keamanan dasar untuk semua response
        $middleware->append(SecurityHeaders::class);

        // Di ngrok dan Railway semua request lewat proxy. Tanpa ini IP pelanggan,
        // HTTPS, dan alamat dari route() terbaca salah.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        // Kalau sudah login lalu buka /login atau /daftar, arahkan ke halaman sesuai peran
        $middleware->redirectUsersTo(fn () => auth()->user()?->homeUrl() ?? route('catalog.index'));

        // Midtrans, TokoVoucher, dan APIGames mengirim notifikasi tanpa token CSRF.
        // Keamanannya dijaga oleh pengecekan signature / header di masing-masing controller.
        $middleware->preventRequestForgery(except: [
            'midtrans/notification',
            'apigames/webhook',
            'tokovoucher/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
