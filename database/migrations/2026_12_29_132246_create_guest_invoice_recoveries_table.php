<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guest_invoice_recoveries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->unique()
                ->constrained('orders')
                ->cascadeOnDelete();

            $table->char('code_hash', 64)->nullable();

            $table->unsignedTinyInteger('attempts')->default(0);

            $table->timestamp('requested_at')->nullable();

            $table->timestamp('expires_at')->nullable();

            $table->timestamp('last_recovered_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_invoice_recoveries');
    }
};
