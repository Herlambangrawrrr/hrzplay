<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_payments', function (Blueprint $table) {
            $table->id();

            // Relasi ke pesanan HRZPLAY.
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();

            // Identitas payment gateway.
            $table->string('gateway', 30)->default('midtrans');

            // ID transaksi yang dibuat HRZPLAY untuk Midtrans.
            $table->string('gateway_order_id', 50)->unique();

            // ID transaksi yang diberikan Midtrans.
            $table->string('gateway_transaction_id', 100)
                ->nullable()
                ->unique();

            // Data Snap Checkout.
            $table->string('snap_token', 255)->nullable();
            $table->text('redirect_url')->nullable();

            // Status transaksi dari payment gateway.
            $table->string('status', 40)->default('pending');

            // Metode pembayaran, misalnya QRIS atau bank_transfer.
            $table->string('payment_type', 60)->nullable();

            // Snapshot nominal transaksi.
            $table->unsignedBigInteger('gross_amount');

            // Masa berlaku pembayaran.
            $table->timestamp('expires_at')->nullable();

            // Waktu pembayaran berhasil.
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();

            $table->index(['order_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_payments');
    }
};