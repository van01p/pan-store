<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RecordAuditLog
{
    private const MUTATING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function handle(Request $request, Closure $next): Response
    {
        // Ambil user sebelum request diproses (untuk logout, user sudah hilang sesudahnya)
        $user = $request->user();

        $response = $next($request);

        // Hanya aksi admin dan owner yang dicatat. Aktivitas pelanggan (misalnya logout) tidak.
        if ($user && $user->isStaff() && in_array($request->method(), self::MUTATING_METHODS, true)) {
            AuditLog::create([
                'user_id' => $user->id,
                'action' => $request->route()?->getName() ?? $request->path(),
                'method' => $request->method(),
                // Hanya path, tanpa query string, supaya token/data sensitif tidak ikut tercatat
                'url' => Str::limit('/'.ltrim($request->path(), '/'), 250, ''),
                'description' => 'HTTP '.$response->getStatusCode(),
                'ip_address' => $request->ip(),
            ]);
        }

        return $response;
    }
}
