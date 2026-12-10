<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F42 - Valeurs des referentiels avec dates d'effet (versionnage temporel).
     * Chaque modification cree un nouvel enregistrement, pas de UPDATE destructif.
     */
    public function up(): void
    {
        Schema::create('referential_values', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('referential_id');
            $table->string('code', 100);
            $table->string('label', 255);
            $table->json('value_json')->nullable();
            $table->json('scope_json')->nullable();
            $table->enum('status', ['draft', 'scheduled', 'active', 'expired', 'inactive'])->default('draft');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->string('motif', 500)->nullable();
            $table->string('justificatif_path', 500)->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('referential_id')->references('id')->on('referentials')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['referential_id', 'status']);
            $table->index(['referential_id', 'effective_from']);
            $table->index('code');
            $table->unique(['referential_id', 'code', 'effective_from'], 'ref_values_unique_effective');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referential_values');
    }
};
