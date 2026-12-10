<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F04 - RG-F04-03 : chaque modele propose est appuye d'une offre OU d'une pro forma
     * et d'une fiche technique. PRIMA attend PLUSIEURS offres comparatives par sourcing
     * (nombre minimum fixe dans PRM-06).
     *
     * Une seule offer est marquee is_retained=true, pointee par sourcings.proposed_model_code.
     */
    public function up(): void
    {
        Schema::create('sourcing_offers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('sourcing_id');
            $table->uuid('dealer_id')->nullable();
            $table->string('model_code', 50);
            $table->decimal('price_ht', 15, 2);
            $table->decimal('price_ttc', 15, 2)->nullable();
            $table->integer('delivery_lead_weeks')->nullable();
            $table->integer('warranty_duration_months')->nullable();
            $table->integer('warranty_km')->nullable();
            $table->json('options_json')->nullable();
            $table->json('technical_specs_json')->nullable();
            $table->string('offer_path', 500)->nullable();
            $table->string('pro_forma_path', 500)->nullable();
            $table->string('technical_sheet_path', 500)->nullable();
            $table->boolean('is_retained')->default(false);
            $table->text('comments')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('sourcing_id')->references('id')->on('sourcings')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index('sourcing_id');
            $table->index(['sourcing_id', 'is_retained']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sourcing_offers');
    }
};
