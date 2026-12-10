<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Passe vehicle_histories.action de ENUM strict a VARCHAR(50).
 *
 * Motif : les nouvelles actions (ex: 'soft_deleted', 'restored') ne sont pas dans
 * l'ENUM d'origine -> SQLSTATE[01000] Data truncated -> erreur 500 sur la
 * suppression logique de vehicule.
 *
 * Solution : VARCHAR(50) accepte toute valeur, la validation reste dans le code
 * applicatif (constantes du modele VehicleHistory).
 */
return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        DB::statement("ALTER TABLE vehicle_histories MODIFY COLUMN action VARCHAR(50) NOT NULL");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        DB::statement("ALTER TABLE vehicle_histories MODIFY COLUMN action ENUM('created','updated','validated','rejected','status_changed','synchronized') NOT NULL");
    }
};
