<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collective_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_demand_id')->unique()->constrained('buyer_demands')->onDelete('cascade');
            $table->string('batch_code', 50)->unique();
            $table->decimal('total_quantity', 12, 2);
            $table->enum('status', ['collecting', 'fulfilled', 'partially_fulfilled', 'expired', 'cancelled'])->default('collecting');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collective_batches');
    }
};
