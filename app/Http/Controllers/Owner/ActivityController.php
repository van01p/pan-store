<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ActivityController extends Controller
{
    /**
     * Memantau kerja admin: ringkasan pesanan yang ditangani dan jejak aktivitas terbaru.
     */
    public function index(): View
    {
        $ringkasan = DB::table('orders')
            ->join('users', 'users.id', '=', 'orders.handled_by')
            ->selectRaw('users.name, users.role, COUNT(*) as total, SUM(orders.status = ?) as berhasil, SUM(orders.status = ?) as gagal', ['success', 'failed'])
            ->groupBy('users.id', 'users.name', 'users.role')
            ->orderByDesc('total')
            ->get();

        $log = AuditLog::with('user')->latest()->limit(200)->get();

        return view('owner.activity', compact('ringkasan', 'log'));
    }
}
