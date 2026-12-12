<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('harvest_plans', function (Blueprint $table) {
            $table->decimal('target_price', 12, 2)->nullable()->after('available_quantity');
        });

        Schema::table('product_listings', function (Blueprint $table) {
            $table->foreignId('harvest_plan_id')
                ->nullable()
                ->after('commodity_id')
                ->constrained('harvest_plans')
                ->nullOnDelete();
            $table->softDeletes();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('payment_method', 50)->default('bank_transfer')->after('payment_type');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });

        Schema::table('product_listings', function (Blueprint $table) {
            $table->dropForeign(['harvest_plan_id']);
            $table->dropColumn(['harvest_plan_id', 'deleted_at']);
        });

        Schema::table('harvest_plans', function (Blueprint $table) {
            $table->dropColumn('target_price');
        });
    }
};
