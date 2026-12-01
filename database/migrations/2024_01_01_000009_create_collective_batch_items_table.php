<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collective_batch_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collective_batch_id')->constrained('collective_batches')->onDelete('cascade');
            $table->foreignId('harvest_plan_id')->constrained('harvest_plans')->onDelete('cascade');
            $table->decimal('contributed_quantity', 12, 2);
            $table->decimal('accepted_quantity', 12, 2)->default(0);
            $table->decimal('unit_price', 12, 2);
            $table->enum('status', ['draft', 'pending', 'accepted', 'packing', 'shipped', 'completed', 'rejected', 'cancelled', 'auto_cancelled'])->default('draft');
            $table->dateTime('accepted_at')->nullable();
            $table->dateTime('packed_at')->nullable();
            $table->dateTime('shipped_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collective_batch_items');
    }
};
