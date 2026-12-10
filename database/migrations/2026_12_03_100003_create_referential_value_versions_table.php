<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F42 - Historique des versions d'une valeur de referentiel.
     * Audit complet des modifications avec snapshot + qui, quand, pourquoi.
     */
    public function up(): void
    {
        Schema::create('referential_value_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('referential_value_id');
            $table->json('version_data');
            $table->uuid('changed_by')->nullable();
            $table->dateTime('changed_at');
            $table->enum('change_type', ['create', 'update', 'deactivate']);
            $table->string('motif', 500)->nullable();
            $table->timestamps();

            $table->foreign('referential_value_id')->references('id')->on('referential_values')->onDelete('cascade');
            $table->foreign('changed_by')->references('id')->on('users')->onDelete('set null');

            $table->index('referential_value_id');
            $table->index('changed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referential_value_versions');
    }
};
