<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F04 - Pieces jointes du sourcing (offres, pro forma, fiches techniques, synthese validation).
     */
    public function up(): void
    {
        Schema::create('sourcing_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('sourcing_id');
            $table->string('type', 50);
            $table->string('file_path', 500);
            $table->string('original_name', 255)->nullable();
            $table->bigInteger('size_bytes')->nullable();
            $table->integer('version')->default(1);
            $table->uuid('uploaded_by')->nullable();
            $table->dateTime('uploaded_at');
            $table->timestamps();

            $table->foreign('sourcing_id')->references('id')->on('sourcings')->onDelete('cascade');
            $table->foreign('uploaded_by')->references('id')->on('users')->onDelete('set null');

            $table->index('sourcing_id');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sourcing_attachments');
    }
};
