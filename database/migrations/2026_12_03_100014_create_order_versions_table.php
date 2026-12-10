<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F05 - Versions successives de la lettre de commande (PDF + Word).
     * Une version modificatrice conserve l'historique.
     */
    public function up(): void
    {
        Schema::create('order_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->integer('version_number');
            $table->string('pdf_path', 500)->nullable();
            $table->string('word_path', 500)->nullable();
            $table->string('signed_version_path', 500)->nullable();
            $table->date('signed_at')->nullable();
            $table->string('signed_by', 255)->nullable();
            $table->boolean('is_modificatrice')->default(false);
            $table->string('modification_motif', 255)->nullable();
            $table->json('snapshot_data')->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->unique(['order_id', 'version_number']);
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_versions');
    }
};
