<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Étend l'enum des statuts pour couvrir la soumission à validation
        // (RG-F41-02 séparation gestionnaire / validateur).
        DB::statement("ALTER TABLE vehicle_grids MODIFY COLUMN status ENUM('revision','submitted','validated','archived') NOT NULL DEFAULT 'revision'");

        Schema::table('vehicle_grids', function (Blueprint $table) {
            if (!Schema::hasColumn('vehicle_grids', 'submitted_by')) {
                $table->uuid('submitted_by')->nullable()->after('status');
                $table->timestamp('submitted_at')->nullable()->after('submitted_by');
            }
            if (!Schema::hasColumn('vehicle_grids', 'rejected_by')) {
                $table->uuid('rejected_by')->nullable()->after('validated_at');
                $table->timestamp('rejected_at')->nullable()->after('rejected_by');
                $table->text('rejection_motif')->nullable()->after('rejected_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_grids', function (Blueprint $table) {
            if (Schema::hasColumn('vehicle_grids', 'submitted_by')) {
                $table->dropColumn(['submitted_by', 'submitted_at']);
            }
            if (Schema::hasColumn('vehicle_grids', 'rejected_by')) {
                $table->dropColumn(['rejected_by', 'rejected_at', 'rejection_motif']);
            }
        });

        DB::statement("ALTER TABLE vehicle_grids MODIFY COLUMN status ENUM('revision','validated','archived') NOT NULL DEFAULT 'revision'");
    }
};
