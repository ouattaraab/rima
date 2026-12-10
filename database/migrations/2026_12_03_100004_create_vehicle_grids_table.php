<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F41 - Versions de la grille des vehicules autorises.
     * Une seule version 'validated' effective a la fois.
     */
    public function up(): void
    {
        Schema::create('vehicle_grids', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('version', 20)->unique();
            $table->enum('status', ['revision', 'validated', 'archived'])->default('revision');
            $table->date('effective_from')->nullable();
            $table->uuid('validated_by')->nullable();
            $table->dateTime('validated_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('validated_by')->references('id')->on('users')->onDelete('set null');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_grids');
    }
};
