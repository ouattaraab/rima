<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('referential_values', function (Blueprint $table) {
            if (!Schema::hasColumn('referential_values', 'owner_metier')) {
                $table->string('owner_metier', 50)->nullable()->after('scope_json');
            }
            if (!Schema::hasColumn('referential_values', 'value_type')) {
                $table->string('value_type', 30)->nullable()->after('owner_metier');
            }
            if (!Schema::hasColumn('referential_values', 'unit')) {
                $table->string('unit', 30)->nullable()->after('value_type');
            }
            if (!Schema::hasColumn('referential_values', 'inactivated_by')) {
                $table->uuid('inactivated_by')->nullable()->after('created_by');
                $table->timestamp('inactivated_at')->nullable()->after('inactivated_by');
            }
        });

        // Valeur par defaut pour les valeurs existantes : proprietaire = celui du referentiel.
        DB::statement("
            UPDATE referential_values rv
            INNER JOIN referentials r ON r.id = rv.referential_id
            SET rv.owner_metier = COALESCE(r.owner_direction, 'ADMIN')
            WHERE rv.owner_metier IS NULL
        ");

        DB::statement("UPDATE referential_values SET value_type='text' WHERE value_type IS NULL");
    }

    public function down(): void
    {
        Schema::table('referential_values', function (Blueprint $table) {
            if (Schema::hasColumn('referential_values', 'owner_metier')) {
                $table->dropColumn(['owner_metier', 'value_type', 'unit']);
            }
            if (Schema::hasColumn('referential_values', 'inactivated_by')) {
                $table->dropColumn(['inactivated_by', 'inactivated_at']);
            }
        });
    }
};
