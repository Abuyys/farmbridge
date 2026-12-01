<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_demands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('commodity_id')->constrained('commodities')->onDelete('restrict');
            $table->decimal('required_quantity', 12, 2);
            $table->decimal('fulfilled_quantity', 12, 2)->default(0);
            $table->decimal('buyer_price', 12, 2);
            $table->string('required_grade', 50)->nullable();
            $table->date('needed_date');
            $table->dateTime('deadline_at');
            $table->text('delivery_location');
            $table->enum('status', ['open', 'fulfilled', 'partially_fulfilled', 'expired', 'cancelled'])->default('open');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_demands');
    }
};
