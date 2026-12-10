<?php

namespace App\Console\Commands;

use App\Domain\Incorporation\Models\Order;
use App\Domain\User\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * F05 CT-F05-05 : alerte « date de livraison annoncée dépassée ».
 *
 * Pour chaque commande active (sent/ack_received) dont expected_delivery_date
 * est antérieure à aujourd'hui et qui n'est pas encore delivered, émet une
 * notification in-app à DLA + DBCG + DCGFL + DFC.
 */
class OrderDeliveryDelayAlert extends Command
{
    protected $signature = 'orders:delivery-delay-alert
        {--dry : Simule sans écrire de notification}';

    protected $description = 'F05 CT-F05-05 — alerte si date de livraison annoncée dépassée.';

    public function handle(): int
    {
        $today = now()->toDateString();

        $orders = Order::whereIn('status', ['sent', 'ack_received'])
            ->whereNotNull('expected_delivery_date')
            ->whereDate('expected_delivery_date', '<', $today)
            ->get();

        $this->info("Commandes en retard de livraison : {$orders->count()}.");
        if ($orders->isEmpty()) {
            return self::SUCCESS;
        }

        // Destinataires CDC CT-F05-05 : DLA + DBCG + DFC + DCGFL
        $recipientIds = User::role([
            'agent_dla', 'validateur_dla',
            'agent_dbcg', 'validateur_dbcg',
            'agent_dfc', 'validateur_dfc',
            'agent_dcgfl', 'validateur_dcgfl',
        ])->pluck('id')->all();

        $now = now();
        $rows = [];
        $skipped = 0;

        foreach ($orders as $order) {
            // Déduplication 24h.
            $exists = DB::table('notifications')
                ->where('type', 'order.delivery_delay')
                ->where('data', 'like', '%"order_id":"' . $order->id . '"%')
                ->where('created_at', '>=', $now->copy()->subDay())
                ->exists();
            if ($exists) { $skipped++; continue; }

            $daysLate = (int) $order->expected_delivery_date->diffInDays($now);
            $title = 'Retard de livraison concessionnaire';
            $message = "La commande {$order->order_number} devait être livrée il y a {$daysLate} jour(s). Vérifier auprès du concessionnaire.";
            $data = json_encode([
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'expected_delivery_date' => $order->expected_delivery_date->toDateString(),
                'days_late' => $daysLate,
            ]);

            foreach ($recipientIds as $uid) {
                $rows[] = [
                    'id' => (string) Str::uuid(),
                    'user_id' => $uid,
                    'type' => 'order.delivery_delay',
                    'title' => $title,
                    'message' => $message,
                    'data' => $data,
                    'read_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($this->option('dry')) {
            $this->warn("[DRY] " . count($rows) . " notifs prêtes, {$skipped} dédoublonnées.");
            return self::SUCCESS;
        }

        if ($rows) {
            DB::table('notifications')->insert($rows);
        }
        $this->info("Notifs insérées : " . count($rows) . " (dédoublonnées : {$skipped}).");
        return self::SUCCESS;
    }
}
