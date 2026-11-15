<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code')->unique();
            $table->foreignId('game_id')->constrained();
            $table->foreignId('product_id')->constrained();

            // Data akun game pelanggan
            $table->string('game_user_id');
            $table->string('game_server_id')->nullable();
            $table->string('nickname')->nullable();          // hasil cek ID valid
            $table->string('customer_contact')->nullable();  // opsional (WA/email)

            // Snapshot harga saat order, supaya laporan tetap benar kalau harga produk berubah
            $table->string('product_name');
            $table->unsignedInteger('price');
            $table->unsignedInteger('cost_price');

            $table->enum('status', ['pending', 'paid', 'processing', 'success', 'failed', 'expired'])
                  ->default('pending');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('provider_ref')->nullable();      // referensi transaksi dari Unipin
            $table->text('note')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
