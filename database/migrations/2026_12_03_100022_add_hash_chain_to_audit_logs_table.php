<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 0 L1-08 - Audit log immuable via hash chaine (blockchain-like).
     * Chaque entree contient le hash de l'entree precedente + le sien, falsification detectable.
     */
    public function up(): void
    {
        if (!Schema::hasTable('audit_logs')) {
            return;
        }

        Schema::table('audit_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('audit_logs', 'previous_hash')) {
                $table->char('previous_hash', 64)->nullable()->after('created_at');
            }
            if (!Schema::hasColumn('audit_logs', 'current_hash')) {
                $table->char('current_hash', 64)->nullable()->after('previous_hash');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('audit_logs')) {
            return;
        }

        Schema::table('audit_logs', function (Blueprint $table) {
            if (Schema::hasColumn('audit_logs', 'previous_hash')) {
                $table->dropColumn('previous_hash');
            }
            if (Schema::hasColumn('audit_logs', 'current_hash')) {
                $table->dropColumn('current_hash');
            }
        });
    }
};
