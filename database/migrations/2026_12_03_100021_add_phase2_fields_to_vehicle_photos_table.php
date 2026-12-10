<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F09 - Dossier photographique progressif.
     * Ajoute step, view_type, GPS, lien reserve, et obligatoire (mandatory).
     */
    public function up(): void
    {
        Schema::table('vehicle_photos', function (Blueprint $table) {
            $table->string('step', 50)->nullable()->after('photo_type');
            $table->string('view_type', 50)->nullable()->after('step');
            $table->string('gps_coordinates', 100)->nullable()->after('view_type');
            $table->decimal('gps_accuracy', 6, 2)->nullable()->after('gps_coordinates');
            $table->uuid('reserve_id')->nullable()->after('gps_accuracy');
            $table->boolean('mandatory')->default(false)->after('reserve_id');

            $table->foreign('reserve_id')->references('id')->on('delivery_reserves')->onDelete('set null');

            $table->index(['vehicle_id', 'step']);
            $table->index('view_type');
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_photos', function (Blueprint $table) {
            $table->dropForeign(['reserve_id']);
            $table->dropColumn([
                'step',
                'view_type',
                'gps_coordinates',
                'gps_accuracy',
                'reserve_id',
                'mandatory',
            ]);
        });
    }
};
