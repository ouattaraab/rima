<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // CT-F08-02 : unique partielle sur définitives seulement
        // (deux provisoires peuvent avoir le même numéro si migration historique)
        // MySQL ne supporte pas WHERE sur UNIQUE → on le fait via index composite + trigger / app-level,
        // mais on peut poser un index unique composite (type, number) qui bloque aussi doublon provisoire
        // identique, ce qui est acceptable côté CDC.
        Schema::table('registrations', function (Blueprint $table) {
            $table->unique(['type', 'number'], 'registrations_type_number_unique');
        });

        // P1-9 : Workflow rejet DBCG
        Schema::table('registrations', function (Blueprint $table) {
            // status pour cycle de vie : draft | pending_dbcg | verified | rejected_by_dbcg
            $table->string('workflow_status', 30)->default('draft')->after('verified_by');
            $table->text('rejection_reason')->nullable()->after('chassis_discrepancy_notes');
            $table->timestamp('rejected_at')->nullable()->after('rejection_reason');
            $table->uuid('rejected_by')->nullable()->after('rejected_at');
            $table->foreign('rejected_by')->references('id')->on('users')->nullOnDelete();

            // P1-10 : validation DBCG élargie (3 comparaisons CDC)
            $table->boolean('equipment_code_match')->nullable()->after('chassis_discrepancy_flag');
            $table->boolean('immobilisation_number_match')->nullable()->after('equipment_code_match');

            // Index pour reporting
            $table->index('workflow_status', 'registrations_workflow_status_index');
        });

        // Initialiser le workflow_status pour les lignes existantes
        DB::statement("UPDATE registrations SET workflow_status = CASE
            WHEN type = 'provisional' THEN 'provisional_active'
            WHEN type = 'definitive' AND verified_by_dbcg = 1 THEN 'verified'
            WHEN type = 'definitive' THEN 'pending_dbcg'
            ELSE 'draft'
        END");
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropUnique('registrations_type_number_unique');
            $table->dropForeign(['rejected_by']);
            $table->dropIndex('registrations_workflow_status_index');
            $table->dropColumn([
                'workflow_status',
                'rejection_reason',
                'rejected_at',
                'rejected_by',
                'equipment_code_match',
                'immobilisation_number_match',
            ]);
        });
    }
};
