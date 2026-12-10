<?php

namespace App\Console\Commands;

use App\Domain\Referential\Models\ReferentialValue;
use App\Providers\Phase2NotificationServiceProvider;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * F42 P1-15 : CT-F42-12 — alerte sur valeur arrivant en fin d'effet sans version suivante.
 * Déclenche si effective_to <= J+30 et aucune valeur suivante (scheduled) pour le même code+scope.
 */
class F42EndingSoonAlert extends Command
{
    protected $signature = 'f42:ending-soon-alert {--days=30}';
    protected $description = 'F42 - Alerte fin d\'effet proche sans version suivante (CT-F42-12).';

    public function handle(): int
    {
        $days = (int) $this->option('days') ?: 30;
        $horizon = CarbonImmutable::today()->addDays($days);

        $endingSoon = ReferentialValue::where('status', 'active')
            ->whereNotNull('effective_to')
            ->where('effective_to', '<=', $horizon)
            ->where('effective_to', '>=', CarbonImmutable::today())
            ->with('referential')
            ->get();

        $alerts = 0;
        foreach ($endingSoon as $v) {
            // Chercher version suivante.
            $hasNext = ReferentialValue::where('referential_id', $v->referential_id)
                ->where('code', $v->code)
                ->where('status', 'scheduled')
                ->where('effective_from', '>', $v->effective_to)
                ->exists();

            if ($hasNext) {
                continue;
            }

            $ref = $v->referential;
            Phase2NotificationServiceProvider::writeDbNotifications(
                roles: ['admin_sodeci', 'admin_fonctionnel'],
                type: 'f42.ending_soon_no_next',
                title: 'Valeur référentielle en fin d\'effet, aucune version suivante',
                body: "La valeur {$v->code} du référentiel {$ref->code} arrive en fin d'effet le " . $v->effective_to->format('d/m/Y') . " et aucune version suivante n'est programmée.",
                data: [
                    'value_id' => $v->id,
                    'referential_id' => $v->referential_id,
                    'value_code' => $v->code,
                    'effective_to' => $v->effective_to->toDateString(),
                    'url' => url("/f42/{$v->referential_id}"),
                ],
            );
            $alerts++;
        }

        $this->info("F42 CT-F42-12 : {$alerts} alerte(s) envoyée(s) (horizon {$days} jours).");
        return self::SUCCESS;
    }
}
