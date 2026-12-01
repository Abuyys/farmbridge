<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_recommendation_id')->constrained('match_recommendations')->onDelete('cascade');
            $table->foreignId('harvest_plan_id')->constrained('harvest_plans')->onDelete('cascade');
            $table->decimal('matched_quantity', 12, 2);
            $table->decimal('match_score', 5, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_items');
    }
};
