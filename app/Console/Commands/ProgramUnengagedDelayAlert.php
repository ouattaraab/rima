<?php

namespace App\Console\Commands;

use App\Domain\Incorporation\Models\Program;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Incorporation\Services\PrmResolver;
use App\Domain\Notification\Models\Notification;
use App\Domain\User\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * F01 - Alerte J-X (paramètre PRM-01, défaut 90 jours) : pour chaque ligne planifiée
 * d'un programme validé, si la date de livraison souhaitée approche sans que la
 * commande F05 n'ait été engagée, alerter DLA + DBCG + DFC + DCGFL.
 *
 * Planifié quotidiennement à 07:00 via routes/console.php.
 */
class ProgramUnengagedDelayAlert extends Command
{
    protected $signature = 'alerts:program-unengaged {--dry-run}';

    protected $description = 'F01 - Alerte commande non engagee a J-X de la date cible.';

    public function handle(PrmResolver $prm): int
    {
        $days = $prm->commandUnengagedAlertDays();
        $threshold = now()->addDays($days)->toDateString();
        $today = now()->toDateString();
        $dryRun = (bool) $this->option('dry-run');

        $this->line("Fenetre d'alerte : date livraison <= {$threshold} (J-{$days}) et aucune commande engagee.");

        $linesQuery = DB::table('program_lines as pl')
            ->join('vehicle_programs as p', 'p.id', '=', 'pl.program_id')
            ->leftJoin('order_lines as ol', 'ol.program_line_id', '=', 'pl.id')
            ->whereIn('p.status', ['validated', 'locked'])
            ->whereNull('p.deleted_at')
            ->whereNull('pl.deleted_at')
            ->whereNotNull('pl.desired_delivery_date')
            ->where('pl.desired_delivery_date', '<=', $threshold)
            ->where('pl.desired_delivery_date', '>=', $today)
            ->whereIn('pl.status', ['planned', 'draft'])
            ->whereNull('ol.id')
            ->select([
                'pl.id as line_id',
                'pl.equipment_code',
                'pl.desired_delivery_date',
                'p.id as program_id',
                'p.exercise_year',
            ])
            ->get();

        $this->line("Lignes en alerte : " . $linesQuery->count());

        if ($linesQuery->isEmpty()) {
            return self::SUCCESS;
        }

        $roles = ['agent_dla', 'validateur_dla', 'agent_dbcg', 'agent_dfc', 'agent_dcgfl'];
        $recipients = User::role($roles)->get();
        if ($recipients->isEmpty()) {
            $this->warn("Aucun destinataire eligible (roles DLA/DBCG/DFC/DCGFL).");
            return self::SUCCESS;
        }

        $totalWritten = 0;
        foreach ($linesQuery as $line) {
            foreach ($recipients as $user) {
                $data = [
                    'program_id' => $line->program_id,
                    'program_line_id' => $line->line_id,
                    'equipment_code' => $line->equipment_code,
                    'exercise_year' => $line->exercise_year,
                    'desired_delivery_date' => $line->desired_delivery_date,
                    'url' => url("/f01/{$line->program_id}"),
                ];
                $title = "Commande non engagee a J-{$days} - " . ($line->equipment_code ?? '(code provisoire)');
                $body = "Ligne du programme {$line->exercise_year} - date cible {$line->desired_delivery_date} : aucune commande F05 rattachee. Engager rapidement.";

                if ($dryRun) {
                    $this->line(" - {$user->email} : {$title}");
                    continue;
                }

                try {
                    // Dedupe simple : un enregistrement par user + line + jour
                    $exists = Notification::where('user_id', $user->id)
                        ->where('type', 'f01.command_unengaged')
                        ->where('created_at', '>=', now()->startOfDay())
                        ->whereJsonContains('data->program_line_id', $line->line_id)
                        ->exists();
                    if ($exists) {
                        continue;
                    }

                    Notification::create([
                        'user_id' => $user->id,
                        'type' => 'f01.command_unengaged',
                        'title' => mb_strimwidth($title, 0, 200),
                        'message' => $body,
                        'data' => $data,
                    ]);
                    $totalWritten++;
                } catch (\Throwable $e) {
                    Log::warning('[alerts:program-unengaged] ecriture echec', ['error' => $e->getMessage()]);
                }
            }
        }

        $this->info("{$totalWritten} notification(s) ecrite(s).");
        return self::SUCCESS;
    }
}
