<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_game_accounts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('game_id')
                ->constrained('games')
                ->restrictOnDelete();

            $table->string('game_user_id', 100);
            $table->string('game_zone_id', 100)->default('');

            $table->string('username', 100)->nullable();
            $table->string('display_name', 128)->nullable();
            $table->string('label', 60)->nullable();

            $table->boolean('is_favorite')->default(false);

            $table->timestamp('last_verified_at')->nullable();

            $table->timestamps();

            $table->unique([
                'user_id',
                'game_id',
                'game_user_id',
                'game_zone_id',
            ], 'saved_game_accounts_identity_unique');

            $table->index([
                'user_id',
                'is_favorite',
            ], 'saved_game_accounts_user_favorite_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_game_accounts');
    }
};
