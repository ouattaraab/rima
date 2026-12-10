<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vehicle_id')->constrained('vehicles');
            $table->foreignUuid('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('fuel_type_id')->constrained('fuel_types');
            $table->string('source', 30)->comment('station_interne, station_externe, carte_carburant, cuve, bon_carburant');
            $table->decimal('quantity_liters', 8, 2);
            $table->decimal('unit_price', 8, 2);
            $table->decimal('total_cost', 10, 2);
            $table->integer('mileage_at_fill')->nullable()->comment('Kilometrage au compteur');
            $table->date('fill_date');
            $table->string('station_name', 100)->nullable();
            $table->string('card_number', 50)->nullable();
            $table->string('bon_number', 50)->nullable();
            $table->string('receipt_photo')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('draft')->comment('draft, validated, rejected');
            $table->foreignUuid('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->text('rejection_comment')->nullable();
            $table->foreignUuid('created_by')->constrained('users');
            $table->foreignUuid('import_id')->nullable()->constrained('fuel_imports')->nullOnDelete();
            $table->timestamps();

            $table->index(['vehicle_id', 'fill_date']);
            $table->index('status');
            $table->index('fill_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_records');
    }
};
