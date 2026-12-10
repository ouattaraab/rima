<?php

namespace App\Console\Commands;

use App\Domain\Incorporation\Models\Financing;
use App\Domain\Incorporation\Services\PrmResolver;
use App\Domain\Notification\Notifications\Phase2\FinancingEndingSoon;
use App\Domain\User\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Alerte quotidienne : financements (crédit-bail) dont l'échéance théorique
 * approche dans l'horizon PRM-10 (default 30 jours).
 */
class FinancingEndingAlert extends Command
{
    protected $signature = 'financing:ending-alert {--dry-run}';
    protected $description = "Envoie une notification FinancingEndingSoon aux DFC pour les financements proches de l'échéance";

    public function handle(PrmResolver $prm): int
    {
        $days = (int) $prm->financingEndAlertDays();
        $today = CarbonImmutable::today();
        $cutoff = $today->addDays($days);

        $financings = Financing::query()
            ->whereNotNull('withdrawal_start_date')
            ->whereNotNull('financing_duration_months')
            ->get()
            ->filter(function (Financing $f) use ($today, $cutoff) {
                $end = CarbonImmutable::parse($f->withdrawal_start_date)
                    ->addMonths((int) $f->financing_duration_months);
                return $end->between($today, $cutoff);
            });

        $this->info("{$financings->count()} financement(s) à alerter (horizon {$days} jours).");

        if ($this->option('dry-run')) {
            foreach ($financings as $f) {
                $end = CarbonImmutable::parse($f->withdrawal_start_date)
                    ->addMonths((int) $f->financing_duration_months);
                $this->line(" - {$f->id} (contrat {$f->contract_number}) : fin théorique {$end->toDateString()}");
            }
            return self::SUCCESS;
        }

        $recipients = User::role(['agent_dfc'])->get();
        if ($recipients->isEmpty()) {
            $this->warn('Aucun destinataire DFC trouvé.');
            return self::SUCCESS;
        }

        foreach ($financings as $f) {
            $end = CarbonImmutable::parse($f->withdrawal_start_date)
                ->addMonths((int) $f->financing_duration_months);
            $daysRemaining = (int) $today->diffInDays($end);
            foreach ($recipients as $user) {
                $user->notify(new FinancingEndingSoon($f, $daysRemaining));
            }
        }

        $this->info('Notifications envoyées.');
        return self::SUCCESS;
    }
}
