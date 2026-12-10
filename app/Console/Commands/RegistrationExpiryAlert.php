<?php

namespace App\Console\Commands;

use App\Domain\Incorporation\Services\PrmResolver;
use App\Domain\Incorporation\Services\RegistrationService;
use App\Providers\Phase2NotificationServiceProvider;
use Illuminate\Console\Command;

/**
 * F08 — CT-F08-05 : alerte J-PRM-09 avant expiration provisoire.
 * Notifie en DB et par mail les gestionnaires DLA/DBCG.
 */
class RegistrationExpiryAlert extends Command
{
    protected $signature = 'registration:expiry-alert {--days= : Override du nombre de jours}';

    protected $description = 'F08 CT-F08-05 - Alerte les immatriculations provisoires qui expirent bientôt';

    public function handle(RegistrationService $service, PrmResolver $prm): int
    {
        $days = (int) ($this->option('days') ?? $prm->provisionalRegistrationAlertDays());
        $this->info("Recherche des immatriculations provisoires expirant dans {$days} jours ou moins...");

        $expiring = $service->expiringProvisionals($days);

        if ($expiring->isEmpty()) {
            $this->info('Aucune immatriculation ne va expirer dans cette fenêtre.');
            return self::SUCCESS;
        }

        $this->warn($expiring->count() . ' immatriculation(s) à surveiller :');

        $payload = [];
        foreach ($expiring as $reg) {
            $vehicle = $reg->vehicle;
            $daysLeft = $reg->validity_end ? now()->diffInDays($reg->validity_end, false) : 0;

            $this->line(sprintf(
                '  - %s | vehicule %s | expire le %s (%d jours)',
                $reg->number,
                $vehicle?->chassis_number ?? '?',
                $reg->validity_end?->format('Y-m-d') ?? '?',
                $daysLeft
            ));

            $payload[] = [
                'registration_id' => $reg->id,
                'number' => $reg->number,
                'chassis' => $vehicle?->chassis_number,
                'validity_end' => $reg->validity_end?->toDateString(),
                'days_remaining' => (int) $daysLeft,
                'url' => url("/f08/{$reg->id}"),
            ];
        }

        // CT-F08-05 : notification réelle (DB + mail via Phase2NotificationServiceProvider)
        Phase2NotificationServiceProvider::writeDbNotifications(
            roles: ['agent_dla', 'validateur_dla', 'agent_dbcg', 'validateur_dbcg'],
            type: 'f08.provisional_expiring',
            title: $expiring->count() . ' immatriculation(s) provisoire(s) proche(s) d\'expiration',
            body: "Dans la fenêtre J-{$days}, {$expiring->count()} plaque(s) provisoire(s) expire(nt). Démarrez les démarches définitives.",
            data: [
                'window_days' => $days,
                'items' => $payload,
                'url' => url('/f08?filter=provisionals_expiring'),
            ],
        );

        $this->info('Notifications envoyées aux gestionnaires DLA + DBCG.');
        return self::SUCCESS;
    }
}
