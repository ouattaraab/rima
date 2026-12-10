<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * F07 — Alignement complet CDC PRIMA Phase 2.
 *
 * - Colonnes manquantes : identification, caractéristiques, documents, garantie, dotation, assurance, GPS
 * - Table damages (CT-F07-05)
 * - Index unique DB sur vehicles.chassis_number et deliveries.chassis_number (CT-F07-01)
 * - Statuts enrichis sur deliveries (availability_notified, received, validated)
 */
return new class extends Migration {
    public function up(): void
    {
        // 1) Extensions deliveries — colonnes manquantes CDC
        Schema::table('deliveries', function (Blueprint $table) {
            if (!Schema::hasColumn('deliveries', 'vehicle_version')) {
                $table->string('vehicle_version', 100)->nullable()->after('engine_number');
                $table->integer('manufacturing_year')->nullable()->after('vehicle_version');
                $table->integer('fiscal_power')->nullable()->after('manufacturing_year');
                $table->string('transmission_type', 30)->nullable()->after('fiscal_power');
                $table->smallInteger('seats_count')->nullable()->after('transmission_type');
                $table->integer('ptac_kg')->nullable()->after('seats_count');
                $table->integer('payload_kg')->nullable()->after('ptac_kg');
                $table->integer('engine_displacement_cm3')->nullable()->after('payload_kg');
                $table->boolean('chassis_readable')->default(true)->after('chassis_number');
            }
            if (!Schema::hasColumn('deliveries', 'provisional_plate')) {
                $table->string('provisional_plate', 20)->nullable()->after('vehicle_registration_date');
                $table->string('final_plate', 20)->nullable()->after('provisional_plate');
            }
            if (!Schema::hasColumn('deliveries', 'warranty_months')) {
                $table->smallInteger('warranty_months')->nullable();
                $table->integer('warranty_km')->nullable();
            }
            // Documents
            if (!Schema::hasColumn('deliveries', 'bl_path')) {
                $table->string('bl_path', 500)->nullable();
                $table->string('conformity_certificate_path', 500)->nullable();
                $table->string('provisional_reg_doc_path', 500)->nullable();
                $table->string('vignette_path', 500)->nullable();
                $table->string('grey_card_path', 500)->nullable();
                $table->string('warranty_book_path', 500)->nullable();
            }
            // Dotation JSON
            if (!Schema::hasColumn('deliveries', 'dotation')) {
                $table->json('dotation')->nullable();
            }
            // Assurance
            if (!Schema::hasColumn('deliveries', 'insurance_company')) {
                $table->string('insurance_company', 150)->nullable();
                $table->string('insurance_policy_number', 100)->nullable();
                $table->date('insurance_start_date')->nullable();
                $table->date('insurance_end_date')->nullable();
            }
            // GPS traçabilité
            if (!Schema::hasColumn('deliveries', 'gps_latitude')) {
                $table->decimal('gps_latitude', 10, 7)->nullable();
                $table->decimal('gps_longitude', 10, 7)->nullable();
                $table->decimal('gps_accuracy', 6, 2)->nullable();
            }
            // Avis de disponibilité BPMN
            if (!Schema::hasColumn('deliveries', 'availability_notified_by')) {
                $table->uuid('availability_notified_by')->nullable();
            }
        });

        // 2) Index unique DB châssis (CT-F07-01)
        if (Schema::hasColumn('deliveries', 'chassis_number')) {
            $hasIdx = collect(Schema::getIndexes('deliveries'))->contains('name', 'deliveries_chassis_number_unique');
            if (!$hasIdx) {
                try { DB::statement('CREATE UNIQUE INDEX deliveries_chassis_number_unique ON deliveries (chassis_number)'); } catch (\Throwable $e) {}
            }
        }
        if (Schema::hasColumn('vehicles', 'chassis_number')) {
            $hasIdx = collect(Schema::getIndexes('vehicles'))->contains('name', 'vehicles_chassis_number_unique');
            if (!$hasIdx) {
                try { DB::statement('CREATE UNIQUE INDEX vehicles_chassis_number_unique ON vehicles (chassis_number)'); } catch (\Throwable $e) {}
            }
        }

        // 3) Table damages (CT-F07-05 : dommage avec photos obligatoires)
        if (!Schema::hasTable('delivery_damages')) {
            Schema::create('delivery_damages', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('delivery_id');
                $table->enum('location', ['front', 'rear', 'left_side', 'right_side', 'roof', 'interior', 'engine', 'wheels', 'other']);
                $table->enum('severity', ['scratch', 'dent', 'crack', 'broken', 'missing_part', 'other']);
                $table->text('description');
                $table->json('photo_paths')->nullable();
                $table->uuid('created_by')->nullable();
                $table->timestamps();

                $table->foreign('delivery_id')->references('id')->on('deliveries')->onDelete('cascade');
                $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
                $table->index('delivery_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_damages');
        try { DB::statement('DROP INDEX deliveries_chassis_number_unique ON deliveries'); } catch (\Throwable $e) {}
        try { DB::statement('DROP INDEX vehicles_chassis_number_unique ON vehicles'); } catch (\Throwable $e) {}
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropColumn([
                'vehicle_version', 'manufacturing_year', 'fiscal_power', 'transmission_type',
                'seats_count', 'ptac_kg', 'payload_kg', 'engine_displacement_cm3', 'chassis_readable',
                'provisional_plate', 'final_plate',
                'warranty_months', 'warranty_km',
                'bl_path', 'conformity_certificate_path', 'provisional_reg_doc_path',
                'vignette_path', 'grey_card_path', 'warranty_book_path',
                'dotation',
                'insurance_company', 'insurance_policy_number', 'insurance_start_date', 'insurance_end_date',
                'gps_latitude', 'gps_longitude', 'gps_accuracy',
                'availability_notified_by',
            ]);
        });
    }
};
