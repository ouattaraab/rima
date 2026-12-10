<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F42 - Catalogue des referentiels.
     * Centralise les meta-donnees de chaque referentiel : ORG, VEH, STA, BUD, PAR, MOT, PRM, RGL.
     */
    public function up(): void
    {
        Schema::create('referentials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 50)->unique();
            $table->enum('family', ['ORG', 'VEH', 'STA', 'BUD', 'PAR', 'MOT', 'PRM', 'RGL']);
            $table->string('label', 255);
            $table->text('description')->nullable();
            $table->string('owner_direction', 50)->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('family');
            $table->index('owner_direction');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referentials');
    }
};
