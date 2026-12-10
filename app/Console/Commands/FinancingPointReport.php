<?php

namespace App\Console\Commands;

use App\Domain\Incorporation\Models\Financing;
use App\Domain\Incorporation\Models\Order;
use App\Domain\User\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * F06 — Notification périodique « Point des commandes de véhicules ».
 *
 * Destinataires CDC : DL, Gestionnaire DBCG, Gestionnaire DFC.
 * Contenu : nombre total de commandes, montants crédit-bail vs fonds propres, financements en attente.
 *
 * Programmé hebdomadaire (voir bootstrap/app.php).
 */
class FinancingPointReport extends Command
{
    protected $signature = 'financing:point-report {--dry-run}';
    protected $description = "F06 — notification périodique point des commandes de véhicules (DL + DBCG + DFC).";

    public function handle(): int
    {
        $stats = [
            'total_orders' => Order::whereNotIn('status', ['cancelled'])->count(),
            'credit_bail_count' => Financing::where('mode', 'credit_bail')->where('approval_status', 'approved')->count(),
            'funds_own_count' => Financing::where('mode', 'funds_own')->where('approval_status', 'approved')->count(),
            'pending_approval' => Financing::where('approval_status', 'pending_validator_dfc')->count(),
            'credit_bail_amount' => Financing::where('mode', 'credit_bail')
                ->where('approval_status', 'approved')
                ->join('orders', 'orders.id', '=', 'financings.order_id')
                ->sum('orders.total_amount_ttc'),
            'funds_own_amount' => Financing::where('mode', 'funds_own')
                ->where('approval_status', 'approved')
                ->join('orders', 'orders.id', '=', 'financings.order_id')
                ->sum('orders.total_amount_ttc'),
        ];

        $msg = sprintf(
            "Point commandes véhicules : %d commandes actives | Crédit-bail : %d (%s FCFA) | Fonds propres : %d (%s FCFA) | En attente Validateur DFC : %d.",
            $stats['total_orders'],
            $stats['credit_bail_count'], number_format((float) $stats['credit_bail_amount'], 0, ',', ' '),
            $stats['funds_own_count'], number_format((float) $stats['funds_own_amount'], 0, ',', ' '),
            $stats['pending_approval']
        );
        $this->info($msg);

        $recipients = User::role(['agent_dl_achats', 'validateur_dl_achats', 'agent_dbcg', 'validateur_dbcg', 'agent_dfc', 'validateur_dfc'])->pluck('id')->all();
        if (empty($recipients)) {
            $this->warn('Aucun destinataire trouvé.');
            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->warn("[DRY] " . count($recipients) . " destinataires cibles.");
            return self::SUCCESS;
        }

        $now = now();
        $rows = [];
        foreach ($recipients as $uid) {
            $rows[] = [
                'id' => (string) Str::uuid(),
                'user_id' => $uid,
                'type' => 'financing.point_report',
                'title' => 'Point commandes de véhicules',
                'message' => $msg,
                'data' => json_encode($stats),
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('notifications')->insert($rows);
        $this->info("Point envoyé à " . count($rows) . " utilisateurs.");
        return self::SUCCESS;
    }
}
