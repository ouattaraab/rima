<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F07 - Reserves emises lors de la reception (defauts, non-conformites).
     * Chaque reserve peut referencer des photos (vehicle_photos.reserve_id).
     */
    public function up(): void
    {
        Schema::create('delivery_reserves', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('delivery_id');
            $table->text('description');
            $table->enum('severity', ['minor', 'major', 'blocker'])->default('minor');
            $table->enum('status', ['open', 'lifted'])->default('open');
            $table->date('lifted_at')->nullable();
            $table->uuid('lifted_by')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('delivery_id')->references('id')->on('deliveries')->onDelete('cascade');
            $table->foreign('lifted_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index('delivery_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_reserves');
    }
};
