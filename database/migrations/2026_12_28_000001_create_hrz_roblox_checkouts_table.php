<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hrz_roblox_checkouts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->unique();
            $table->string('reference', 40)->unique();
            $table->string('mode', 12);
            $table->string('profile_id', 24);
            $table->string('display_name', 128);
            $table->unsignedInteger('robux');
            $table->unsignedInteger('regular');
            $table->unsignedInteger('total');
            $table->string('state', 32)->default('new');
            $table->text('snap_token')->nullable();
            $table->string('transaction_id', 100)->nullable();
            $table->string('payment_type', 60)->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hrz_roblox_checkouts');
    }
};
