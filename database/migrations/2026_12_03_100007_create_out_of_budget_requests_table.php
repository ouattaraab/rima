<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F03 - Demandes de vehicules hors budget (renouvellement anticipe ou extension).
     */
    public function up(): void
    {
        Schema::create('out_of_budget_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('request_number', 50)->unique();
            $table->enum('need_type', ['renouvellement_anticipe', 'extension_non_budgetisee']);
            $table->string('motif', 100);
            $table->text('detailed_justification')->nullable();
            $table->string('requesting_direction', 50);
            $table->string('beneficiary_matricule', 10)->nullable();
            $table->boolean('beneficiary_pool')->default(false);
            $table->enum('nature', ['Vehicule', 'Moto']);
            $table->string('category_code', 50);
            $table->integer('quantity')->default(1);
            $table->decimal('unit_estimate', 15, 2)->nullable();
            $table->date('desired_delivery_date')->nullable();
            $table->uuid('replaced_vehicle_id')->nullable();
            $table->text('dbcg_availability_notes')->nullable();
            $table->enum('state', [
                'draft',
                'submitted',
                'validated',
                'complement_requested',
                'reported',
                'rejected',
            ])->default('draft');
            $table->dateTime('submission_date')->nullable();
            $table->dateTime('dbcg_decision_date')->nullable();
            $table->uuid('dbcg_decision_by')->nullable();
            $table->text('dbcg_decision_motif')->nullable();
            $table->dateTime('dcgfl_decision_date')->nullable();
            $table->uuid('dcgfl_decision_by')->nullable();
            $table->text('dcgfl_decision_motif')->nullable();
            $table->date('reexamination_date')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('replaced_vehicle_id')->references('id')->on('vehicles')->onDelete('set null');
            $table->foreign('dbcg_decision_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('dcgfl_decision_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index('state');
            $table->index('requesting_direction');
            $table->index('submission_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('out_of_budget_requests');
    }
};
