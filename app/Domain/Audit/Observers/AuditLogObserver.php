<?php

namespace App\Domain\Audit\Observers;

use App\Domain\Audit\Models\AuditLog;
use Illuminate\Support\Facades\DB;

/**
 * Phase 0 L1-08 : chaine de hash sha256 sur audit_logs.
 *
 * - Avant insert, on prend le current_hash du dernier audit_log existant (ou GENESIS si premier)
 * - On calcule current_hash = sha256(previous_hash + payload)
 * - Toute falsification posterieure casse la chaine et est detectee par audit:verify-chain
 *
 * Attention : la table audit_logs est generalement remplie via le middleware AuditLogMiddleware.
 * L'observer se greffe sur son insert et complete previous_hash + current_hash.
 */
class AuditLogObserver
{
    public function creating(AuditLog $audit): void
    {
        $previous = DB::table('audit_logs')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->value('current_hash');

        $previousHash = $previous ?: AuditLog::GENESIS_HASH;
        $audit->previous_hash = $previousHash;

        if (!$audit->created_at) {
            $audit->created_at = now();
            $audit->updated_at = $audit->created_at;
        }

        $audit->current_hash = $audit->computeCurrentHash($previousHash);
    }
}
