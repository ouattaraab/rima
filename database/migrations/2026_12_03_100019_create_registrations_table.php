<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F08 - Immatriculations provisoires et definitives.
     * Un vehicule peut avoir plusieurs registrations successives.
     */
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('vehicle_id');
            $table->enum('type', ['provisional', 'definitive']);
            $table->string('number', 50);
            $table->date('issue_date');
            $table->date('validity_start')->nullable();
            $table->date('validity_end')->nullable();
            $table->string('document_path', 500)->nullable();
            $table->date('posted_date')->nullable();
            $table->boolean('verified_by_dbcg')->default(false);
            $table->dateTime('verified_at')->nullable();
            $table->uuid('verified_by')->nullable();
            $table->boolean('chassis_discrepancy_flag')->default(false);
            $table->text('chassis_discrepancy_notes')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('vehicle_id')->references('id')->on('vehicles')->onDelete('cascade');
            $table->foreign('verified_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['vehicle_id', 'type']);
            $table->index('number');
            $table->index('validity_end');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
