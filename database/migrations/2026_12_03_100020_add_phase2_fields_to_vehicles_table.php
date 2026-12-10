<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute les colonnes Phase 2 a la table vehicles :
     * - lien vers program_line (origine)
     * - machine d'etats + tags
     * - dates de mise en service reelle/comptable
     */
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->uuid('program_line_id')->nullable()->after('id');
            $table->string('current_status', 30)->nullable()->after('program_line_id');
            $table->json('current_tags')->nullable()->after('current_status');
            $table->date('delivery_date')->nullable()->after('current_tags');
            $table->date('real_service_date')->nullable()->after('delivery_date');
            $table->date('accounting_service_date')->nullable()->after('real_service_date');
            $table->uuid('replaced_by_program_line_id')->nullable()->after('accounting_service_date');
            $table->integer('current_mileage')->nullable()->after('replaced_by_program_line_id');

            $table->foreign('program_line_id')->references('id')->on('program_lines')->onDelete('set null');
            $table->foreign('replaced_by_program_line_id')->references('id')->on('program_lines')->onDelete('set null');

            $table->index('current_status');
            $table->index('delivery_date');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropForeign(['program_line_id']);
            $table->dropForeign(['replaced_by_program_line_id']);
            $table->dropColumn([
                'program_line_id',
                'current_status',
                'current_tags',
                'delivery_date',
                'real_service_date',
                'accounting_service_date',
                'replaced_by_program_line_id',
                'current_mileage',
            ]);
        });
    }
};
