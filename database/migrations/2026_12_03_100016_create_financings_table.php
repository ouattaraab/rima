<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F06 - Financement (fonds propres via J@DE OU credit-bail via contrat bancaire).
     */
    public function up(): void
    {
        Schema::create('financings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id')->unique();
            $table->enum('mode', ['credit_bail', 'funds_own']);
            // Fonds propres
            $table->string('jade_order_reference', 50)->nullable();
            $table->string('pro_forma_invoice_path', 500)->nullable();
            // Credit-bail
            $table->uuid('bank_id')->nullable();
            $table->date('bank_mail_sent_date')->nullable();
            $table->date('contract_received_date')->nullable();
            $table->date('contract_signed_sodeci_date')->nullable();
            $table->date('contract_signed_bank_date')->nullable();
            $table->string('contract_path', 500)->nullable();
            $table->string('contract_number', 100)->nullable();
            $table->string('financing_bond_number', 100)->nullable();
            $table->date('financing_bond_date')->nullable();
            $table->integer('financing_duration_months')->nullable();
            $table->date('withdrawal_start_date')->nullable();
            $table->decimal('withdrawal_amount', 15, 2)->nullable();
            $table->enum('tag', ['gage', 'fonds_propre'])->nullable();
            $table->uuid('created_by')->nullable();
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->foreign('bank_id')->references('id')->on('banks')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');

            $table->index('mode');
            $table->index('bank_id');
            $table->index('withdrawal_start_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financings');
    }
};
