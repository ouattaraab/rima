<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F01 - Traçabilité des révisions post-validation (RG-F01-09).
     * Toute révision ultérieure d'un programme validé enregistre un motif,
     * la cible de la révision (programme | ligne), et le diff before/after.
     * Pas de workflow de validation sur la révision.
     */
    public function up(): void
    {
        Schema::create('program_revisions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('program_id');
            $table->uuid('program_line_id')->nullable();
            $table->enum('target', ['program', 'line_create', 'line_update', 'line_delete'])->default('program');
            $table->text('motif');
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->uuid('created_by')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('program_id')->references('id')->on('vehicle_programs')->onDelete('cascade');
            $table->foreign('program_line_id')->references('id')->on('program_lines')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['program_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_revisions');
    }
};
