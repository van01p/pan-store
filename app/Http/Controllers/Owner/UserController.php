<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Owner mengelola akun admin dan owner (staf). Akun pelanggan dibuat sendiri lewat halaman Daftar
 * dan tidak dikelola di sini.
 * Akun tidak dihapus, hanya dinonaktifkan, supaya riwayat "ditangani oleh" dan jejak aktivitas tetap utuh.
 */
class UserController extends Controller
{
    public const PERAN = [
        'admin' => 'Admin',
        'owner' => 'Owner',
    ];

    public function index(Request $request): View
    {
        $users = User::whereIn('role', array_keys(self::PERAN))
            ->orderByDesc('is_active')
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return view('owner.users.index', [
            'users' => $users,
            'peran' => self::PERAN,
            'saya' => $request->user(),
        ]);
    }

    public function create(): View
    {
        $user = new User();
        $user->role = 'admin';
        $user->is_active = true;

        return view('owner.users.form', [
            'user' => $user,
            'peran' => self::PERAN,
            'diriSendiri' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $user = new User();
        // role dan is_active diisi langsung (tidak lewat mass assignment)
        $user->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // di-hash otomatis oleh cast "hashed"
            'role' => $data['role'],
            'is_active' => $data['is_active'],
        ]);
        $user->save();

        return redirect()->route('owner.users.index')
            ->with('success', 'Akun '.$user->name.' berhasil dibuat.');
    }

    public function edit(Request $request, User $user): View
    {
        abort_unless($user->isStaff(), 404);

        return view('owner.users.form', [
            'user' => $user,
            'peran' => self::PERAN,
            'diriSendiri' => $user->is($request->user()),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isStaff(), 404);

        $diriSendiri = $user->is($request->user());
        $data = $this->validated($request, $user);

        // Owner tidak boleh menurunkan peran atau menonaktifkan akunnya sendiri.
        // Dengan begitu selalu ada minimal satu owner aktif (yang sedang login ini).
        if ($diriSendiri) {
            $data['role'] = $user->role;
            $data['is_active'] = true;
        }

        $user->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'is_active' => $data['is_active'],
        ]);

        $gantiPassword = filled($data['password'] ?? null);

        if ($gantiPassword) {
            $user->password = $data['password'];
        }

        $baruDinonaktifkan = $user->isDirty('is_active') && ! $user->is_active;
        $keluarkan = $gantiPassword || $baruDinonaktifkan;

        if ($keluarkan) {
            // Cookie "Ingat saya" yang lama jadi tidak berlaku
            $user->setRememberToken(Str::random(60));
        }

        $user->save();

        if ($keluarkan) {
            $this->hapusSesi($user, $diriSendiri ? $request->session()->getId() : null);
        }

        $pesan = 'Akun '.$user->name.' berhasil diperbarui.';

        if ($baruDinonaktifkan) {
            $pesan .= ' Akun ini sudah dinonaktifkan dan dikeluarkan dari semua perangkat.';
        } elseif ($gantiPassword && ! $diriSendiri) {
            $pesan .= ' Password diganti, akun ini dikeluarkan dari semua perangkat.';
        } elseif ($gantiPassword) {
            $pesan .= ' Password diganti, perangkat lain yang memakai akunmu sudah dikeluarkan.';
        }

        return redirect()->route('owner.users.index')->with('success', $pesan);
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(array_keys(self::PERAN))],
            // Wajib saat membuat akun, opsional saat edit (kosong = password tidak diganti)
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'role.required' => 'Pilih peran.',
            'role.in' => 'Peran tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.max' => 'Password maksimal 100 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    /**
     * Mengeluarkan akun dari semua perangkat (hanya berlaku untuk SESSION_DRIVER=database).
     * Kalau akun sendiri, sesi yang sedang dipakai tidak ikut dihapus.
     */
    private function hapusSesi(User $user, ?string $kecualiSesi): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->when($kecualiSesi, fn ($q) => $q->where('id', '!=', $kecualiSesi))
            ->delete();
    }
}
