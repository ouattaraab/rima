<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Passe vehicle_photos.photo_type de ENUM strict a VARCHAR(50).
 *
 * Motif: le code (back-office web) peut envoyer n'importe quelle clef de form
 * (ex: 'chassis_plate', 'driver_license_X') qui n'etait pas dans l'ENUM ->
 * SQLSTATE[01000] Data truncated -> erreur 500 a l'upload.
 *
 * Solution: VARCHAR(50) accepte toute valeur, la validation reste au niveau
 * du Form Request (UploadPhotoRequest).
 */
return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        DB::statement("ALTER TABLE vehicle_photos MODIFY COLUMN photo_type VARCHAR(50) NOT NULL");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        DB::statement("ALTER TABLE vehicle_photos MODIFY COLUMN photo_type ENUM('front','rear','side','additional','registration_card','chassis','driver_license','registration_plate','temp_registration_plate') NOT NULL");
    }
};
