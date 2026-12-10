<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        DB::statement("ALTER TABLE vehicle_photos MODIFY COLUMN photo_type ENUM('front', 'rear', 'side', 'additional', 'registration_card', 'chassis', 'driver_license', 'registration_plate', 'temp_registration_plate') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        DB::statement("ALTER TABLE vehicle_photos MODIFY COLUMN photo_type ENUM('front', 'rear', 'side', 'additional', 'registration_card', 'chassis') NOT NULL");
    }
};
