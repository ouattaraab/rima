<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('violations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference', 30)->unique(); // PV-2026-0001
            $table->foreignUuid('vehicle_id')->constrained('vehicles');
            $table->foreignUuid('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 30); // exces_vitesse, stationnement, defaut_assurance...
            $table->date('violation_date');
            $table->string('location', 255)->nullable();
            $table->decimal('fine_amount', 10, 2);
            $table->decimal('paid_amount', 10, 2)->nullable()->default(0);
            $table->date('payment_date')->nullable();
            $table->string('payment_status', 20)->default('unpaid'); // unpaid, partial, paid
            $table->string('payment_reference', 50)->nullable();
            $table->date('due_date')->nullable();
            $table->text('description')->nullable();
            $table->json('photos')->nullable();
            $table->string('status', 20)->default('draft'); // draft, confirmed, paid, contested
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['vehicle_id', 'violation_date']);
            $table->index('payment_status');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('violations');
    }
};
