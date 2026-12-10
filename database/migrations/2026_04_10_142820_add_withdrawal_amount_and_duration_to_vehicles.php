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
        Schema::table('vehicles', function (Blueprint $table) {
            $table->decimal('withdrawal_amount', 15, 2)->nullable()->after('withdrawal_end_date');
            $table->unsignedSmallInteger('withdrawal_duration_months')->nullable()->after('withdrawal_amount');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['withdrawal_amount', 'withdrawal_duration_months']);
        });
    }
};
