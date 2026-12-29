<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hrz_roblox_checkouts', function (Blueprint $t) {
            $t->text('contact_phone')->nullable();
            $t->string('payment_choice', 24)->default('all');
            $t->boolean('used_voucher')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('hrz_roblox_checkouts', function (Blueprint $t) {
            $t->dropColumn(['contact_phone', 'payment_choice', 'used_voucher']);
        });
    }
};
