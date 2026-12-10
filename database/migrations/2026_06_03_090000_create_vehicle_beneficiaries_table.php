<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Cree la table vehicle_beneficiaries (mirror de vehicle_drivers).
     * Initialise chaque vehicule avec son conducteur principal comme beneficiaire.
     * Demande client #10 (03/06/2026).
     */
    public function up(): void
    {
        Schema::create('vehicle_beneficiaries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('vehicle_id');
            $table->string('direction', 100);
            $table->string('matricule', 7);
            $table->string('driver_license', 50)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->tinyInteger('position')->unsigned()->default(0);
            $table->timestamps();

            $table->foreign('vehicle_id')->references('id')->on('vehicles')->onDelete('cascade');
            $table->index('vehicle_id');
            $table->unique(['vehicle_id', 'matricule']);
        });

        // Init : pour chaque vehicule, copier le conducteur principal en beneficiaire.
        $primaryDrivers = DB::table('vehicle_drivers')
            ->where('is_primary', true)
            ->whereNotNull('matricule')
            ->where('matricule', '!=', '')
            ->get();

        foreach ($primaryDrivers as $driver) {
            DB::table('vehicle_beneficiaries')->insert([
                'id' => Str::uuid()->toString(),
                'vehicle_id' => $driver->vehicle_id,
                'direction' => $driver->direction ?? '',
                'matricule' => $driver->matricule,
                'driver_license' => $driver->driver_license ?? '',
                'is_primary' => true,
                'position' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_beneficiaries');
    }
};
