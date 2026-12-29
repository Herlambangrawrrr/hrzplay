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

            $table->foreignId('game_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('game_user_id');
            $table->string('game_zone_id')->nullable();
            $table->string('customer_email')->nullable();

            $table->unsignedBigInteger('total_amount');

            $table->string('status')->default('pending');
            $table->string('payment_status')->default('unpaid');

            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};