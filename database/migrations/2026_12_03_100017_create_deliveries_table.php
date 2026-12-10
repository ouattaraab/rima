<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F07 - Fiche reception du vehicule.
     * Declenche la creation du vehicule dans la table vehicles.
     */
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('program_line_id')->unique();
            $table->date('availability_notified_date')->nullable();
            $table->date('delivery_date');
            $table->string('delivery_place', 255)->nullable();
            $table->string('delivery_bl_number', 100)->nullable();
            $table->uuid('received_by')->nullable();
            $table->boolean('sive_control_done')->default(false);
            $table->date('sive_control_date')->nullable();
            $table->uuid('vehicle_id')->nullable();
            $table->json('real_characteristics')->nullable();
            $table->json('conformity_variances')->nullable();
            $table->enum('status', ['draft', 'validated'])->default('draft');
            $table->uuid('validated_by')->nullable();
            $table->dateTime('validated_at')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('program_line_id')->references('id')->on('program_lines')->onDelete('cascade');
            $table->foreign('received_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('vehicle_id')->references('id')->on('vehicles')->onDelete('set null');
            $table->foreign('validated_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index('status');
            $table->index('delivery_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliveries');
    }
};
