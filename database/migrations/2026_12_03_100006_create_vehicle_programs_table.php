<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F01 - Programme budgetaire annuel d'incorporation des vehicules.
     */
    public function up(): void
    {
        Schema::create('vehicle_programs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->year('exercise_year')->unique();
            $table->string('budget_reference', 100)->nullable();
            $table->date('budget_validation_date')->nullable();
            $table->decimal('consolidated_amount', 15, 2)->nullable();
            $table->decimal('notified_amount', 15, 2)->nullable();
            $table->enum('status', ['draft', 'validated', 'locked'])->default('draft');
            $table->uuid('imported_by')->nullable();
            $table->dateTime('imported_at')->nullable();
            $table->uuid('validated_by')->nullable();
            $table->dateTime('validated_at')->nullable();
            $table->string('import_file_path', 500)->nullable();
            $table->json('anomaly_report')->nullable();
            $table->timestamps();

            $table->foreign('imported_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('validated_by')->references('id')->on('users')->onDelete('set null');

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_programs');
    }
};
