<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F01 : Soft delete sur vehicle_programs et program_lines + champs
     * requires_dcgfl_validation (CT-F01-08 renouvellement anticipe)
     * et revision tracking sur program_lines.
     */
    public function up(): void
    {
        Schema::table('vehicle_programs', function (Blueprint $table) {
            if (!Schema::hasColumn('vehicle_programs', 'deleted_at')) {
                $table->softDeletes();
            }
            if (!Schema::hasColumn('vehicle_programs', 'revisions_count')) {
                $table->unsignedInteger('revisions_count')->default(0)->after('anomaly_report');
            }
            if (!Schema::hasColumn('vehicle_programs', 'last_revised_at')) {
                $table->dateTime('last_revised_at')->nullable()->after('revisions_count');
            }
        });

        Schema::table('program_lines', function (Blueprint $table) {
            if (!Schema::hasColumn('program_lines', 'deleted_at')) {
                $table->softDeletes();
            }
            if (!Schema::hasColumn('program_lines', 'requires_dcgfl_validation')) {
                $table->boolean('requires_dcgfl_validation')->default(false)->after('dcgfl_validation_notes');
            }
            if (!Schema::hasColumn('program_lines', 'anomaly_documented')) {
                $table->boolean('anomaly_documented')->default(false)->after('requires_dcgfl_validation');
            }
            if (!Schema::hasColumn('program_lines', 'anomaly_documentation_note')) {
                $table->text('anomaly_documentation_note')->nullable()->after('anomaly_documented');
            }
        });
    }

    public function down(): void
    {
        Schema::table('program_lines', function (Blueprint $table) {
            if (Schema::hasColumn('program_lines', 'anomaly_documentation_note')) {
                $table->dropColumn('anomaly_documentation_note');
            }
            if (Schema::hasColumn('program_lines', 'anomaly_documented')) {
                $table->dropColumn('anomaly_documented');
            }
            if (Schema::hasColumn('program_lines', 'requires_dcgfl_validation')) {
                $table->dropColumn('requires_dcgfl_validation');
            }
            if (Schema::hasColumn('program_lines', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        Schema::table('vehicle_programs', function (Blueprint $table) {
            if (Schema::hasColumn('vehicle_programs', 'last_revised_at')) {
                $table->dropColumn('last_revised_at');
            }
            if (Schema::hasColumn('vehicle_programs', 'revisions_count')) {
                $table->dropColumn('revisions_count');
            }
            if (Schema::hasColumn('vehicle_programs', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};
