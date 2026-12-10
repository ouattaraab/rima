<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F41 - Modeles de vehicules autorises dans la grille.
     * Le code est permanent : jamais reattribuer meme si inactive (RG-F41-07).
     */
    public function up(): void
    {
        Schema::create('grid_models', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('grid_id');
            $table->string('code', 50)->unique();
            $table->enum('nature', ['Vehicule', 'Moto']);
            $table->string('category_code', 50);
            $table->string('usage', 100)->nullable();
            $table->string('brand', 100);
            $table->string('model', 100);
            $table->string('version', 100)->nullable();
            $table->json('technical_specs')->nullable();
            $table->json('options')->nullable();
            $table->decimal('reference_price', 15, 2);
            $table->date('price_date');
            $table->json('dealer_ids')->nullable();
            $table->integer('warranty_duration_months')->nullable();
            $table->integer('warranty_km')->nullable();
            $table->integer('delivery_lead_weeks')->nullable();
            $table->json('attachments')->nullable();
            $table->uuid('replaces_model_id')->nullable();
            $table->string('substitution_motif', 255)->nullable();
            $table->enum('status', ['draft', 'active', 'inactive'])->default('draft');
            $table->date('inactivated_at')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('grid_id')->references('id')->on('vehicle_grids')->onDelete('cascade');
            $table->foreign('replaces_model_id')->references('id')->on('grid_models')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['grid_id', 'status']);
            $table->index(['nature', 'category_code']);
            $table->index('brand');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grid_models');
    }
};
