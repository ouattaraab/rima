<?php

namespace App\Console\Commands;

use App\Domain\Incorporation\Models\Order;
use App\Domain\Incorporation\Services\PrmResolver;
use App\Domain\User\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * F05 CT-F05-04 : alerte « accusé de réception manquant ».
 *
 * Pour chaque commande envoyée (status=sent) depuis plus de PRM-19 jours
 * et sans ack_received_date, émet une notification in-app au DLA.
 *
 * Déduplique sur 24h pour éviter le spam (clé data.order_id + type).
 */
class OrderAckMissingAlert extends Command
{
    protected $signature = 'orders:ack-alert
        {--dry : Simule sans écrire de notification}';

    protected $description = 'F05 CT-F05-04 — alerte si accusé réception manquant après PRM-19 jours.';

    public function handle(PrmResolver $prm): int
    {
        $days = $prm->orderAckAlertDays();
        $threshold = now()->subDays($days)->toDateString();

        $orders = Order::where('status', 'sent')
            ->whereNull('ack_received_date')
            ->whereNotNull('sent_date')
            ->whereDate('sent_date', '<=', $threshold)
            ->with('creator')
            ->get();

        $this->info("Seuil PRM-19 : {$days} jours. Commandes en alerte : {$orders->count()}.");

        if ($orders->isEmpty()) {
            return self::SUCCESS;
        }

        $dlaIds = User::role(['agent_dla', 'validateur_dla'])->pluck('id')->all();
        $now = now();
        $rows = [];
        $skipped = 0;

        foreach ($orders as $order) {
            // Déduplication : ne pas re-notifier si on l'a fait dans les dernières 24h
            $dupKey = 'order.ack_missing:' . $order->id;
            $exists = DB::table('notifications')
                ->where('type', 'order.ack_missing')
                ->where('data', 'like', '%"order_id":"' . $order->id . '"%')
                ->where('created_at', '>=', $now->copy()->subDay())
                ->exists();
            if ($exists) { $skipped++; continue; }

            $daysLate = $order->sent_date ? (int) $order->sent_date->diffInDays(now()) : $days;
            $title = 'Accusé de réception manquant';
            $message = "La commande {$order->order_number} a été envoyée il y a {$daysLate} jours sans accusé de réception.";
            $data = json_encode([
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'days_late' => $daysLate,
            ]);

            foreach ($dlaIds as $uid) {
                $rows[] = [
                    'id' => (string) Str::uuid(),
                    'user_id' => $uid,
                    'type' => 'order.ack_missing',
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
