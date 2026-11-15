<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topup_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('ref_id')->unique();          // ref_id yang dikirim ke APIGames
            $table->string('product_code');              // kode produk APIGames, contoh UPMBL5
            // sending, pending, processing, success, failed, partial, review
            $table->string('status')->default('sending');
            $table->string('trx_id')->nullable();        // ID transaksi dari APIGames
            $table->string('sn')->nullable();            // serial number / keterangan dari provider
            $table->text('message')->nullable();
            $table->json('payload')->nullable();         // data mentah terakhir dari APIGames
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topup_attempts');
    }
};
