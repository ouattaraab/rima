<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_quotas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('quotable_type');
            $table->uuid('quotable_id');
            $table->string('period_type', 20)->comment('monthly, quarterly, yearly');
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('quota_liters', 10, 2);
            $table->decimal('quota_amount', 12, 2)->nullable();
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['quotable_type', 'quotable_id']);
            $table->index(['period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_quotas');
    }
};
