<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute les champs manquants identifies dans la relecture attentive du CDC
     * (docs/CDC_RELECTURE_PRECISIONS.md §2) sur les tables deja creees.
     */
    public function up(): void
    {
        // vehicle_programs : reference decision DG distincte de reference budget
        Schema::table('vehicle_programs', function (Blueprint $table) {
            $table->string('dg_decision_reference', 100)->nullable()->after('budget_reference');
            $table->date('dg_decision_date')->nullable()->after('dg_decision_reference');
        });

        // program_lines : anomalies, justification renouvellement anticipe, validation DCGFL
        Schema::table('program_lines', function (Blueprint $table) {
            $table->json('anomaly_flags')->nullable()->after('observations');
            $table->text('early_renewal_justification')->nullable()->after('anomaly_flags');
            $table->dateTime('dcgfl_validation_date')->nullable()->after('early_renewal_justification');
            $table->uuid('dcgfl_validator_id')->nullable()->after('dcgfl_validation_date');
            $table->text('dcgfl_validation_notes')->nullable()->after('dcgfl_validator_id');
            $table->integer('import_row_number')->nullable()->after('dcgfl_validation_notes');

            $table->foreign('dcgfl_validator_id')->references('id')->on('users')->onDelete('set null');
        });

        // grid_models : inactivation + activation motifs et auteurs
        Schema::table('grid_models', function (Blueprint $table) {
            $table->string('inactivation_motif', 500)->nullable()->after('inactivated_at');
            $table->uuid('inactivated_by')->nullable()->after('inactivation_motif');
            $table->date('activated_at')->nullable()->after('inactivated_by');
            $table->uuid('activated_by')->nullable()->after('activated_at');

            $table->foreign('inactivated_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('activated_by')->references('id')->on('users')->onDelete('set null');
        });

        // orders : cadence de livraison lorsque plusieurs lignes
        Schema::table('orders', function (Blueprint $table) {
            $table->text('delivery_terms')->nullable()->after('expected_delivery_date');
        });

        // deliveries : kilometrage, date circulation, date CT, cle colonnes dupliquees pour perf
        Schema::table('deliveries', function (Blueprint $table) {
            $table->integer('delivery_mileage')->nullable()->after('delivery_bl_number');
            $table->date('vehicle_registration_date')->nullable()->after('delivery_mileage');
            $table->date('technical_inspection_date')->nullable()->after('vehicle_registration_date');
            $table->string('chassis_number', 50)->nullable()->after('technical_inspection_date');
            $table->string('engine_number', 50)->nullable()->after('chassis_number');
            $table->string('color_received', 50)->nullable()->after('engine_number');
            $table->string('energy_type', 30)->nullable()->after('color_received');
        });

        // registrations : reference administrative (mairie/prefecture)
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('admin_reference', 100)->nullable()->after('document_path');
        });

        // vehicle_photos : timestamp EXIF, lieu texte, snapshot auteur
        Schema::table('vehicle_photos', function (Blueprint $table) {
            $table->dateTime('taken_at')->nullable()->after('gps_accuracy');
            $table->string('location_text', 255)->nullable()->after('taken_at');
            $table->string('photographer_name_snapshot', 255)->nullable()->after('location_text');
        });

        // financings : derogation RG-F06-01 (motos sur fonds propres, vehicules credit-bail)
        Schema::table('financings', function (Blueprint $table) {
            $table->text('derogation_motif')->nullable()->after('tag');
            $table->uuid('derogation_validated_by')->nullable()->after('derogation_motif');
            $table->dateTime('derogation_validated_at')->nullable()->after('derogation_validated_by');

            $table->foreign('derogation_validated_by')->references('id')->on('users')->onDelete('set null');
        });

        // vehicles : date theorique renouvellement (persister le calcul, pas le recalculer : RG-F42-11)
        Schema::table('vehicles', function (Blueprint $table) {
            $table->date('theoretical_renewal_date')->nullable()->after('current_mileage');
            $table->index('theoretical_renewal_date');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropIndex(['theoretical_renewal_date']);
            $table->dropColumn('theoretical_renewal_date');
        });

        Schema::table('financings', function (Blueprint $table) {
            $table->dropForeign(['derogation_validated_by']);
            $table->dropColumn(['derogation_motif', 'derogation_validated_by', 'derogation_validated_at']);
        });

        Schema::table('vehicle_photos', function (Blueprint $table) {
            $table->dropColumn(['taken_at', 'location_text', 'photographer_name_snapshot']);
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn('admin_reference');
        });

        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropColumn([
                'delivery_mileage',
                'vehicle_registration_date',
                'technical_inspection_date',
                'chassis_number',
                'engine_number',
                'color_received',
                'energy_type',
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('delivery_terms');
        });

        Schema::table('grid_models', function (Blueprint $table) {
            $table->dropForeign(['inactivated_by']);
            $table->dropForeign(['activated_by']);
            $table->dropColumn(['inactivation_motif', 'inactivated_by', 'activated_at', 'activated_by']);
        });

        Schema::table('program_lines', function (Blueprint $table) {
            $table->dropForeign(['dcgfl_validator_id']);
            $table->dropColumn([
                'anomaly_flags',
                'early_renewal_justification',
                'dcgfl_validation_date',
                'dcgfl_validator_id',
                'dcgfl_validation_notes',
                'import_row_number',
            ]);
        });

        Schema::table('vehicle_programs', function (Blueprint $table) {
            $table->dropColumn(['dg_decision_reference', 'dg_decision_date']);
        });
    }
};
