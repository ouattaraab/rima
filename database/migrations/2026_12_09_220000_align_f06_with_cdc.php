<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F06 — Alignement complet CDC PRIMA Phase 2.
 *
 * - approval_status + validator fields (BPMN : Validateur DFC approuve mode + dérogation)
 * - dossier_transmitted_at + dossier_transmitted_by (Notification Dossier fonds propres transmis → DL/Achats)
 * - unique(order_id) + unique(jade_order_reference) pour CT-F06-02
 * - index composite pour les rapports §États
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('financings', function (Blueprint $table) {
            if (!Schema::hasColumn('financings', 'approval_status')) {
                $table->enum('approval_status', ['pending_validator_dfc', 'approved', 'rejected'])
                    ->default('pending_validator_dfc')->after('mode');
                $table->date('approved_at')->nullable()->after('approval_status');
                $table->uuid('approved_by')->nullable()->after('approved_at');
                $table->text('rejection_reason')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('financings', 'dossier_transmitted_at')) {
                $table->date('dossier_transmitted_at')->nullable()->after('pro_forma_invoice_path');
                $table->uuid('dossier_transmitted_by')->nullable()->after('dossier_transmitted_at');
            }
        });

        // Backfill : financements existants considérés approuvés (compat MVP1).
        DB::statement("UPDATE financings SET approval_status='approved', approved_at=COALESCE(approved_at, DATE(created_at)) WHERE approval_status='pending_validator_dfc'");

        // Unicité : une seule référence J@DE globale (CT-F06-02 intra-PRIMA)
        $indexes = collect(Schema::getIndexes('financings'))->pluck('name');
        if (!$indexes->contains('financings_jade_order_reference_unique')) {
            // Unique conditionnel impossible en MySQL : on utilise une colonne générée virtuelle
            DB::statement('CREATE UNIQUE INDEX financings_jade_order_reference_unique ON financings (jade_order_reference)');
        }
        if (!$indexes->contains('financings_order_id_unique')) {
            DB::statement('CREATE UNIQUE INDEX financings_order_id_unique ON financings (order_id)');
        }

        // Index pour rapports
        Schema::table('financings', function (Blueprint $table) {
            if (!collect(Schema::getIndexes('financings'))->contains('name', 'financings_bank_mode_idx')) {
                $table->index(['bank_id', 'mode'], 'financings_bank_mode_idx');
            }
            if (!collect(Schema::getIndexes('financings'))->contains('name', 'financings_pending_idx')) {
                $table->index(['mode', 'contract_received_date', 'contract_signed_sodeci_date'], 'financings_pending_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('financings', function (Blueprint $table) {
            $table->dropIndex('financings_bank_mode_idx');
            $table->dropIndex('financings_pending_idx');
        });
        DB::statement('DROP INDEX financings_jade_order_reference_unique ON financings');
        DB::statement('DROP INDEX financings_order_id_unique ON financings');
        Schema::table('financings', function (Blueprint $table) {
            $table->dropColumn(['approval_status', 'approved_at', 'approved_by', 'rejection_reason',
                'dossier_transmitted_at', 'dossier_transmitted_by']);
        });
    }
};
