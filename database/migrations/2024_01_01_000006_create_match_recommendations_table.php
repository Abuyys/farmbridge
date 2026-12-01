<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_demand_id')->constrained('buyer_demands')->onDelete('cascade');
            $table->decimal('match_score', 5, 2);
            $table->decimal('total_quantity', 12, 2);
            $table->enum('status', ['generated', 'reviewed', 'selected', 'rejected'])->default('generated');
            $table->timestamp('generated_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_recommendations');
    }
};
