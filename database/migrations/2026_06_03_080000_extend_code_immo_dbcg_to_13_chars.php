<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Etend code_immo_dbcg de VARCHAR(7) numerique a VARCHAR(13) alphanumerique.
     * Demande client #9 (03/06/2026).
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        DB::statement("ALTER TABLE vehicles MODIFY code_immo_dbcg VARCHAR(13) NULL");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        // Attention : revert tronquera les valeurs > 7 chars et acceptera uniquement numerique cote validation
        DB::statement("ALTER TABLE vehicles MODIFY code_immo_dbcg VARCHAR(7) NULL");
    }
};
