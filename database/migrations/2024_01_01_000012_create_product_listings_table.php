<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farmer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('commodity_id')->constrained('commodities')->onDelete('restrict');
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->decimal('price_per_unit', 12, 2);
            $table->decimal('initial_quantity', 12, 2);
            $table->decimal('available_quantity', 12, 2);
            $table->string('grade', 50)->nullable();
            $table->date('harvest_date')->nullable();
            $table->enum('status', ['draft', 'active', 'sold_out', 'inactive'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_listings');
    }
};
