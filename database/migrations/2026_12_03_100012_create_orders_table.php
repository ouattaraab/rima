<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F05 - Lettre de commande (une commande = plusieurs lignes de programme).
     * Numerotation auto CMD-YYYY-NNNN.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('order_number', 50)->unique();
            $table->uuid('dealer_id')->nullable();
            $table->enum('financing_mode', ['credit_bail', 'funds_own']);
            $table->integer('current_version')->default(1);
            $table->enum('status', ['draft', 'sent', 'ack_received', 'delivered', 'cancelled'])->default('draft');
            $table->date('sent_date')->nullable();
            $table->date('ack_received_date')->nullable();
            $table->date('expected_delivery_date')->nullable();
            $table->decimal('total_amount_ht', 15, 2)->nullable();
            $table->decimal('total_amount_ttc', 15, 2)->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index('status');
            $table->index('dealer_id');
            $table->index('financing_mode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
