<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'delivery_notes')) {
                $table->text('delivery_notes')->nullable()->after('delivery_address');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'cancelled_at')) {
                $table->dateTime('cancelled_at')->nullable()->after('shipped_at');
            }
            if (!Schema::hasColumn('order_items', 'cancellation_reason')) {
                $table->string('cancellation_reason', 255)->nullable()->after('cancelled_at');
            }
            if (!Schema::hasColumn('order_items', 'farmer_seen_cancelled_at')) {
                $table->dateTime('farmer_seen_cancelled_at')->nullable()->after('cancellation_reason');
            }
        });

        if (!Schema::hasTable('chat_messages')) {
            Schema::create('chat_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sender_id')->constrained('users')->onDelete('cascade');
                $table->foreignId('receiver_id')->constrained('users')->onDelete('cascade');
                $table->foreignId('product_listing_id')->nullable()->constrained('product_listings')->nullOnDelete();
                $table->foreignId('buyer_demand_id')->nullable()->constrained('buyer_demands')->nullOnDelete();
                $table->text('message');
                $table->dateTime('read_at')->nullable();
                $table->timestamps();

                $table->index(['sender_id', 'receiver_id']);
                $table->index(['receiver_id', 'read_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');

        Schema::table('order_items', function (Blueprint $table) {
            $cols = array_filter(
                ['cancelled_at', 'cancellation_reason', 'farmer_seen_cancelled_at'],
                fn (string $c) => Schema::hasColumn('order_items', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'delivery_notes')) {
                $table->dropColumn('delivery_notes');
            }
        });
    }
};
