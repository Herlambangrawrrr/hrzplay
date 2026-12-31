<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // null = legacy, false = random credential, true = customer-chosen.
            $table->boolean('local_password_set')->nullable();
        });
        Schema::create('customer_session_grants', function (Blueprint $table) {
            $table->char('fingerprint', 64)->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('last_seen')->index();
            $table->index(['user_id']);
        });
        Schema::create('account_security_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 32);
            $table->unsignedBigInteger('occurred_at')->index();
            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_security_events');
        Schema::dropIfExists('customer_session_grants');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('local_password_set'));
    }
};
