<?php

namespace App\Console\Commands;

use App\Domain\Incorporation\Services\PrmResolver;
use App\Domain\Notification\Notifications\Phase2\RenewalDue;
use App\Domain\User\Models\User;
use App\Domain\Vehicle\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Alerte quotidienne : véhicules dont l'échéance théorique de renouvellement
 * approche dans l'horizon PRM-03 (default 6 mois).
 */
class RenewalDueAlert extends Command
{
    protected $signature = 'renewal:due-alert {--dry-run}';
    protected $description = "Envoie une notification RenewalDue aux DBCG pour les véhicules proches du renouvellement";

    public function handle(PrmResolver $prm): int
    {
        // RG-F02-02 / PRM-03 (CDC p.24) : "horizon paramétrable" avant l'échéance
        // théorique. PrmResolver::renewalAlertMonths() expose maintenant PRM-03
        // avec fallback 6 mois si le référentiel n'a pas de valeur active.
        $horizonMonths = $prm->renewalAlertMonths() ?: 6;
        $today = CarbonImmutable::today();
        $cutoff = $today->addMonths($horizonMonths);

        $vehicles = Vehicle::query()
            ->whereNotNull('theoretical_renewal_date')
            ->whereBetween('theoretical_renewal_date', [$today->toDateString(), $cutoff->toDateString()])
            ->get();

        $this->info("{$vehicles->count()} véhicule(s) à alerter (horizon {$horizonMonths} mois).");

        if ($this->option('dry-run')) {
            foreach ($vehicles as $v) {
                $this->line(" - {$v->id} ({$v->chassis_number}) : {$v->theoretical_renewal_date}");
            }
            return self::SUCCESS;
        }

        // Lot 6 F02 : alerte periodique etendue a DBCG + DLA + DFC (CDC).
        $recipients = User::role([
            'agent_dbcg', 'validateur_dbcg',
            'agent_dla',  'validateur_dla',
            'agent_dfc',  'validateur_dfc',
        ])->get();
        if ($recipients->isEmpty()) {
            $this->warn('Aucun destinataire DBCG/DLA/DFC trouve.');
            return self::SUCCESS;
        }

        // Ecriture directe dans la table `notifications` custom du projet
        // (user_id + title + message + data), meme mecanique que les notifs F01.
        $now = now();
        $rows = [];
        foreach ($vehicles as $v) {
            $months = (int) round($today->diffInMonths(CarbonImmutable::parse($v->theoretical_renewal_date)));
            $title = "Renouvellement a prevoir : {$v->registration_number}";
            $body = "Le vehicule {$v->brand} {$v->model} ({$v->registration_number}) arrive a echeance de renouvellement "
                . "dans {$months} mois (date theorique : "
                . CarbonImmutable::parse($v->theoretical_renewal_date)->format('d/m/Y') . ").";
            foreach ($recipients as $user) {
                $rows[] = [
                    'id'         => (string) \Illuminate\Support\Str::uuid7(),
                    'user_id'    => $user->id,
                    'type'       => 'f02.renewal_due',
                    'title'      => $title,
                    'message'    => $body,
                    'data'       => json_encode([
                        'vehicle_id'     => $v->id,
                        'registration'   => $v->registration_number,
                        'months_to_due'  => $months,
                        'due_date'       => $v->theoretical_renewal_date,
                        'url'            => url('/f02'),
                    ]),
                    'read_at'    => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        if (!empty($rows)) {
            \Illuminate\Support\Facades\DB::table('notifications')->insert($rows);
        }

        $this->info(count($rows) . ' notifications envoyees a ' . $recipients->count() . ' destinataires.');
        return self::SUCCESS;
    }
}
