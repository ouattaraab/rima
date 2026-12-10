<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F41 - RG-F41-11 : historiser toute modification d'un modele Actif
     * (prix, caracteristiques, garanties) avec valeurs avant/apres, date, auteur.
     */
    public function up(): void
    {
        Schema::create('grid_model_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('grid_model_id');
            $table->json('version_data');
            $table->json('diff')->nullable();
            $table->enum('change_type', ['create', 'update', 'activate', 'deactivate', 'substitution']);
            $table->string('motif', 500)->nullable();
            $table->uuid('changed_by')->nullable();
            $table->dateTime('changed_at');
            $table->timestamps();

            $table->foreign('grid_model_id')->references('id')->on('grid_models')->onDelete('cascade');
            $table->foreign('changed_by')->references('id')->on('users')->onDelete('set null');

            $table->index('grid_model_id');
            $table->index('changed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grid_model_versions');
    }
};
