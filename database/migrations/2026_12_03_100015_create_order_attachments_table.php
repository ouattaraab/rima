<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F05 - Pieces jointes de la commande (pro forma, accuse, modificatrice, autre).
     */
    public function up(): void
    {
        Schema::create('order_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->string('type', 50);
            $table->string('file_path', 500);
            $table->string('original_name', 255)->nullable();
            $table->bigInteger('size_bytes')->nullable();
            $table->uuid('uploaded_by')->nullable();
            $table->dateTime('uploaded_at');
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('uploaded_by')->references('id')->on('users')->onDelete('set null');

            $table->index('order_id');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_attachments');
    }
};
