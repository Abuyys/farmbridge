<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('harvest_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farmer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('commodity_id')->constrained('commodities')->onDelete('restrict');
            $table->decimal('estimated_quantity', 12, 2);
            $table->decimal('available_quantity', 12, 2);
            $table->date('estimated_harvest_date');
            $table->string('grade', 50)->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['draft', 'published', 'partially_allocated', 'fully_allocated', 'harvested', 'cancelled'])->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('harvest_plans');
    }
};
