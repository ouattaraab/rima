<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot 4 F02 - RG-F02-04 / RG-F02-08 : trace du rapprochement & annulation
 * sur la table program_lines.
 *
 * Lot 8 F02 : index unique sur replaced_vehicle_id pour garantir
 * applicativement qu'un vehicle ne peut etre rapproche qu'a UNE seule ligne
 * active a la fois (MySQL autorise plusieurs NULL dans un UNIQUE INDEX).
 * Note limite : cet index bloque aussi les lignes 'cancelled' / 'exited'
 * qui portent encore replaced_vehicle_id ; la protection applicative dans
 * RenewalMatchingService reste la reference pour le filtrage par statut.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('program_lines', function (Blueprint $table) {
            if (!Schema::hasColumn('program_lines', 'matched_at')) {
                $table->timestamp('matched_at')->nullable()->after('replaced_vehicle_id');
            }
            if (!Schema::hasColumn('program_lines', 'matched_by')) {
                $table->uuid('matched_by')->nullable()->after('matched_at');
            }
            if (!Schema::hasColumn('program_lines', 'unmatched_at')) {
                $table->timestamp('unmatched_at')->nullable()->after('matched_by');
            }
            if (!Schema::hasColumn('program_lines', 'unmatched_by')) {
                $table->uuid('unmatched_by')->nullable()->after('unmatched_at');
            }
            if (!Schema::hasColumn('program_lines', 'unmatch_reason')) {
                $table->string('unmatch_reason', 255)->nullable()->after('unmatched_by');
            }
        });

        // Lot 8 F02 : UNIQUE index sur replaced_vehicle_id (plusieurs NULL autorises).
        // Documentation : la verification stricte "ligne active" reste applicative.
        if (Schema::hasColumn('program_lines', 'replaced_vehicle_id')) {
            $indexName = 'idx_program_lines_renewal_vehicle';
            $exists = collect(\DB::select('SHOW INDEX FROM program_lines'))
                ->contains(fn ($r) => $r->Key_name === $indexName);
            if (!$exists) {
                try {
                    \DB::statement('CREATE UNIQUE INDEX idx_program_lines_renewal_vehicle ON program_lines (replaced_vehicle_id)');
                } catch (\Throwable $e) {
                    // S'il existait deja des duplicats legacy, on ne bloque pas la migration.
                    \Log::warning('[Lot 8 F02] Impossible de creer idx_program_lines_renewal_vehicle : ' . $e->getMessage());
                }
            }
        }
    }

    public function down(): void
    {
        // Drop de l'index si present.
        try {
            \DB::statement('DROP INDEX idx_program_lines_renewal_vehicle ON program_lines');
        } catch (\Throwable $e) {
            // silent
        }

        Schema::table('program_lines', function (Blueprint $table) {
            foreach (['matched_at','matched_by','unmatched_at','unmatched_by','unmatch_reason'] as $col) {
                if (Schema::hasColumn('program_lines', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
