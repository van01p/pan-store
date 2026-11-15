<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Peran baru "customer": pelanggan yang mendaftar sendiri untuk melihat riwayat top up.
        // Bawaan diubah ke customer supaya akun yang dibuat tanpa peran tidak pernah jadi admin.
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'owner', 'customer'])->default('customer')->change();
        });

        // Pesanan bisa dimiliki pelanggan yang login. Tamu tetap boleh pesan (user_id kosong).
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        // Akun pelanggan harus dihapus dulu sebelum peran "customer" dihapus dari daftar
        DB::table('users')->where('role', 'customer')->delete();

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'owner'])->default('admin')->change();
        });
    }
};
