<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->string('title_en', 180)->nullable();
            $table->text('excerpt_en')->nullable();
            $table->longText('content_en')->nullable();
            $table->string('thumbnail_alt_en', 180)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('news', function (Blueprint $table) {
            $table->dropColumn(['title_en', 'excerpt_en', 'content_en', 'thumbnail_alt_en']);
        });
    }
};
