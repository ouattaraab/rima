<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F01 / F02 / F03 - Ligne individualisee du programme budgetaire = 1 vehicule a acquerir.
     * Origine : budget normal (F01) OU hors budget valide (F03).
     * Code equipement unique dans le parc (RG-F01-04), jamais reutilise.
     */
    public function up(): void
    {
        Schema::create('program_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('program_id')->nullable();
            $table->enum('origin', ['budget', 'out_of_budget'])->default('budget');
            $table->uuid('out_of_budget_request_id')->nullable();
            $table->enum('nature', ['Vehicule', 'Moto']);
            $table->string('category_code', 50);
            $table->enum('need_type', ['renouvellement', 'extension'])->default('renouvellement');
            $table->string('contract_type', 50)->nullable();
            $table->string('equipment_code', 50)->unique();
            $table->boolean('equipment_code_provisional')->default(false);
            $table->string('dbcg_immo_code', 20)->nullable();
            $table->string('beneficiary_matricule', 10)->nullable();
            $table->boolean('beneficiary_pool')->default(false);
            $table->string('structure_code', 20)->nullable();
            $table->string('ci', 50)->nullable();
            $table->date('desired_delivery_date')->nullable();
            $table->tinyInteger('quarter')->unsigned()->nullable();
            $table->integer('quantity')->default(1);
            $table->decimal('unit_budget', 15, 2)->nullable();
            $table->decimal('envelope', 15, 2)->storedAs('COALESCE(unit_budget, 0) * COALESCE(quantity, 1)');
            $table->string('budgeted_model_code', 50)->nullable();
            $table->uuid('replaced_vehicle_id')->nullable();
            $table->enum('prevision_financing', ['credit_bail', 'funds_own'])->nullable();
            $table->enum('status', [
                'draft',
                'planned',
                'in_preparation',
                'ordered',
                'delivered',
                'in_service',
                'exited',
                'cancelled',
            ])->default('draft');
            $table->json('tags')->nullable();
            $table->text('observations')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('program_id')->references('id')->on('vehicle_programs')->onDelete('set null');
            $table->foreign('out_of_budget_request_id')->references('id')->on('out_of_budget_requests')->onDelete('set null');
            $table->foreign('replaced_vehicle_id')->references('id')->on('vehicles')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['program_id', 'status']);
            $table->index('origin');
            $table->index('nature');
            $table->index('structure_code');
            $table->index('desired_delivery_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_lines');
    }
};
