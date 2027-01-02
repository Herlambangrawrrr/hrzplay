<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regular_checkout_intents', function (Blueprint $table) {
            $table->char('intent_hash', 64)->primary();
            $table->char('actor_hash', 64);
            $table->char('payload_hash', 64);
            $table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        if (DB::table('regular_checkout_intents')->exists()) {
            throw new RuntimeException('Retain the populated checkout ledger when reverting application code.');
        }

        Schema::drop('regular_checkout_intents');
    }
};
