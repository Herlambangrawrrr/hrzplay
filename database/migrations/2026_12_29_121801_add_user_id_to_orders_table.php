
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('order_code')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(
                ['user_id', 'created_at'],
                'orders_user_id_created_at_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['user_id']);

            $table->dropIndex(
                'orders_user_id_created_at_index'
            );

            $table->dropColumn('user_id');
        });
    }
};
