<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F05 - Lignes de la commande (une ligne de programme ne peut etre que dans UNE commande active).
     */
    public function up(): void
    {
        Schema::create('order_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->uuid('program_line_id')->unique();
            $table->string('model_code', 50);
            $table->decimal('retained_price', 15, 2);
            $table->integer('quantity')->default(1);
            $table->decimal('line_total', 15, 2)->storedAs('retained_price * quantity');
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('program_line_id')->references('id')->on('program_lines')->onDelete('restrict');

            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_lines');
    }
};
