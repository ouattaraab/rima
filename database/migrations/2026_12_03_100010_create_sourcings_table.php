<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F04 - Sourcing : choix du modele et du concessionnaire pour une ligne de programme.
     */
    public function up(): void
    {
        Schema::create('sourcings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('program_line_id')->unique();
            $table->string('budgeted_model_code', 50)->nullable();
            $table->string('proposed_model_code', 50);
            $table->string('change_motif', 255)->nullable();
            $table->uuid('dealer_id')->nullable();
            $table->decimal('retained_price', 15, 2);
            $table->decimal('budgetary_price_variance', 5, 2)->nullable();
            $table->date('announced_delivery_date')->nullable();
            $table->integer('target_delivery_variance_days')->nullable();
            $table->integer('warranty_duration')->nullable();
            $table->integer('warranty_km')->nullable();
            $table->json('options_json')->nullable();
            $table->text('comparison_notes')->nullable();
            $table->enum('status', ['draft', 'validated'])->default('draft');
            $table->uuid('validated_by')->nullable();
            $table->dateTime('validated_at')->nullable();
            $table->date('validation_session_date')->nullable();
            $table->json('validation_participants')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('program_line_id')->references('id')->on('program_lines')->onDelete('cascade');
            $table->foreign('validated_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index('status');
            $table->index('dealer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sourcings');
    }
};
