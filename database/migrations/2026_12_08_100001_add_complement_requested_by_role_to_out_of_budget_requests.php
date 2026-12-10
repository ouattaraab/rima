<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('out_of_budget_requests', function (Blueprint $table) {
            $table->enum('complement_requested_by_role', ['dbcg', 'dcgfl'])
                ->nullable()
                ->after('reexamination_date')
                ->comment('F03 BPMN - tracage de l etape qui a demande le dernier complement');
        });
    }

    public function down(): void
    {
        Schema::table('out_of_budget_requests', function (Blueprint $table) {
            $table->dropColumn('complement_requested_by_role');
        });
    }
};
