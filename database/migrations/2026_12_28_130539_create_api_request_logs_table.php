<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_request_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('api_key_id')
                ->constrained('api_keys')
                ->cascadeOnDelete();

            $table->string('request_id', 36)->unique();

            $table->string('method', 10);

            $table->string('endpoint', 255);

            $table->unsignedSmallInteger('status_code');

            $table->unsignedInteger('response_time_ms');

            $table->string('error_code', 100)->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['api_key_id', 'created_at']);

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_request_logs');
    }
};
