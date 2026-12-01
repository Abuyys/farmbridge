<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('pending', 'paid', 'packing', 'shipped', 'processing', 'completed', 'cancelled') NOT NULL DEFAULT 'pending'");
        DB::statement("ALTER TABLE order_items MODIFY COLUMN status ENUM('pending', 'paid', 'packing', 'shipped', 'processing', 'completed', 'cancelled') NOT NULL DEFAULT 'pending'");

        Schema::table('order_items', function (Blueprint $table) {
            $table->dateTime('packed_at')->nullable()->after('status');
            $table->dateTime('shipped_at')->nullable()->after('packed_at');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['packed_at', 'shipped_at']);
        });

        DB::statement("ALTER TABLE order_items MODIFY COLUMN status ENUM('pending', 'paid', 'processing', 'completed', 'cancelled') NOT NULL DEFAULT 'pending'");
        DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('pending', 'paid', 'processing', 'completed', 'cancelled') NOT NULL DEFAULT 'pending'");
    }
};
