<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('method');                        // gateway / manual_transfer
            $table->string('gateway')->nullable();           // contoh: midtrans
            $table->string('reference')->nullable();         // id transaksi dari gateway
            $table->unsignedInteger('amount');
            $table->enum('status', ['pending', 'paid', 'failed', 'expired'])->default('pending');
            $table->json('payload')->nullable();             // data mentah dari webhook
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            // Cegah webhook yang datang dobel tercatat dua kali
            $table->unique(['gateway', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
