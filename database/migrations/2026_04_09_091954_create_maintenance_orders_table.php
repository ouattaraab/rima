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
        Schema::create('maintenance_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference', 30)->unique(); // BI-2026-0001
            $table->foreignUuid('vehicle_id')->constrained('vehicles');
            $table->foreignUuid('garage_id')->nullable()->constrained('garages')->nullOnDelete();
            $table->string('type', 20); // preventive, corrective
            $table->string('category', 30); // vidange, freins, pneus, carrosserie, electrique, climatisation, moteur, suspension, autre
            $table->string('priority', 10)->default('medium'); // low, medium, high, urgent
            $table->text('description');
            $table->text('diagnosis')->nullable();
            $table->integer('mileage_at_entry')->nullable();
            $table->date('entry_date');
            $table->date('estimated_completion')->nullable();
            $table->date('actual_completion')->nullable();
            $table->decimal('estimated_cost', 10, 2)->nullable();
            $table->decimal('actual_cost', 10, 2)->nullable();
            $table->decimal('labor_cost', 10, 2)->nullable();
            $table->decimal('parts_cost', 10, 2)->nullable();
            $table->string('status', 20)->default('draft'); // draft, pending, in_progress, completed, cancelled
            $table->foreignUuid('reported_by')->constrained('users');
            $table->foreignUuid('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->foreignUuid('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->text('rejection_comment')->nullable();
            $table->text('notes')->nullable();
            $table->json('photos')->nullable();
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestamps();

            $table->index(['vehicle_id', 'entry_date']);
            $table->index('status');
            $table->index('garage_id');
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('maintenance_orders');
    }
};
