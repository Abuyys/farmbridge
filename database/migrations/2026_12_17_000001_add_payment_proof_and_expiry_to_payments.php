<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'expires_at')) {
                $table->dateTime('expires_at')->nullable()->after('paid_at');
            }
            if (!Schema::hasColumn('payments', 'proof_image_path')) {
                $table->string('proof_image_path', 255)->nullable()->after('expires_at');
            }
            if (!Schema::hasColumn('payments', 'proof_note')) {
                $table->string('proof_note', 255)->nullable()->after('proof_image_path');
            }
            if (!Schema::hasColumn('payments', 'proof_uploaded_at')) {
                $table->dateTime('proof_uploaded_at')->nullable()->after('proof_image_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $cols = array_filter(
                ['expires_at', 'proof_image_path', 'proof_uploaded_at', 'proof_note'],
                fn (string $c) => Schema::hasColumn('payments', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
