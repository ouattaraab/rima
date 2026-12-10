<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F03 - Pieces jointes des demandes hors budget (demande signee, constats, rapports, ...).
     */
    public function up(): void
    {
        Schema::create('out_of_budget_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('request_id');
            $table->string('type', 50);
            $table->string('file_path', 500);
            $table->string('original_name', 255)->nullable();
            $table->bigInteger('size_bytes')->nullable();
            $table->uuid('uploaded_by')->nullable();
            $table->dateTime('uploaded_at');
            $table->timestamps();

            $table->foreign('request_id')->references('id')->on('out_of_budget_requests')->onDelete('cascade');
            $table->foreign('uploaded_by')->references('id')->on('users')->onDelete('set null');

            $table->index('request_id');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('out_of_budget_attachments');
    }
};
