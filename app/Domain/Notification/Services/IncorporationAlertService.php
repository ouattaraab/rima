<?php

namespace App\Domain\Notification\Services;

use App\Domain\Incorporation\Models\Delivery;
use App\Domain\Incorporation\Models\Financing;
use App\Domain\Incorporation\Models\Order;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Incorporation\Models\Registration;
use App\Domain\User\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * F17 - MVP1 : moteur d'alertes programmees pour le flux d'incorporation.
 *
 * Chaque methode retourne un tableau d'alertes a envoyer :
 *   [
 *     ['recipient_user_id' => uuid, 'title' => ..., 'body' => ..., 'url' => ...],
 *     ...
 *   ]
 *
 * Chaque regle est capsulee dans un try/catch : un mismatch de schema ou une
 * table absente n'empeche pas le scheduler de continuer avec les autres regles.
 */
class IncorporationAlertService
{
    private const TZ = 'Africa/Abidjan';

    /**
     * R1 - Alerte budget : ligne de programme dont la date de livraison desiree
     * est dans les 30 prochains jours, encore "en preparation" et sans livraison.
     * Destinataires : superviseurs CIDEC.
     *
     * @return array<int, array{recipient_user_id:string,title:string,body:string,url:string}>
     */
    public function budgetAlerts(): array
    {
        try {
            $today = CarbonImmutable::now(self::TZ)->startOfDay();
            $horizon = $today->addDays(30);

            $lines = ProgramLine::query()
                ->where('status', 'in_preparation')
                ->whereNotNull('desired_delivery_date')
                ->whereBetween('desired_delivery_date', [$today->toDateString(), $horizon->toDateString()])
                ->whereDoesntHave('delivery')
                ->get();

            if ($lines->isEmpty()) {
                return [];
            }

            $recipients = $this->recipientsByRole('supervisor_cidec');
            if (empty($recipients)) {
                return [];
            }

            $alerts = [];
            foreach ($lines as $line) {
                $date = CarbonImmutable::parse($line->desired_delivery_date)->format('d/m/Y');
                $code = $line->equipment_code ?? substr((string) $line->id, 0, 8);
                $title = 'Alerte budget : livraison proche';
                $body = sprintf(
                    'Ligne %s : livraison souhaitee le %s (sous 30 jours) et toujours en preparation.',
                    $code,
                    $date
                );
                $url = url('/program-lines/' . $line->id);

                foreach ($recipients as $userId) {
                    $alerts[] = [
                        'recipient_user_id' => $userId,
                        'title' => $title,
                        'body' => $body,
                        'url' => $url,
                    ];
                }
            }

            return $alerts;
        } catch (\Throwable $e) {
            Log::warning('[IncorporationAlertService::budgetAlerts] ' . $e->getMessage(), [
                'exception' => get_class($e),
            ]);
            return [];
        }
    }

    /**
     * R2 - Alerte reception : commande dont la date de livraison prevue est
     * depassee et qui n'est pas marquee comme totalement livree.
     * Destinataires : superviseurs SODECI.
     *
     * Note schema : la table `orders` expose `expected_delivery_date` (sans
     * `issued_at` + `delivery_delay_days`). On utilise directement cette date
     * comme deadline logique.
     *
     * @return array<int, array{recipient_user_id:string,title:string,body:string,url:string}>
     */
    public function receptionOverdueAlerts(): array
    {
        try {
            $today = CarbonImmutable::now(self::TZ)->startOfDay();

            $orders = Order::query()
                ->whereNotNull('expected_delivery_date')
                ->where('expected_delivery_date', '<', $today->toDateString())
                ->where('status', '!=', 'delivered')
                ->where('status', '!=', 'cancelled')
                ->get();

            if ($orders->isEmpty()) {
                return [];
            }

            $recipients = $this->recipientsByRole('supervisor_sodeci');
            if (empty($recipients)) {
                return [];
            }

            $alerts = [];
            foreach ($orders as $order) {
                $expected = CarbonImmutable::parse($order->expected_delivery_date);
                $daysLate = (int) $expected->diffInDays($today);
                $title = 'Reception en retard';
                $body = sprintf(
                    'Commande %s : date de livraison prevue %s depassee de %d jour(s). Statut : %s.',
                    $order->order_number ?? substr((string) $order->id, 0, 8),
                    $expected->format('d/m/Y'),
                    $daysLate,
                    $order->status ?? 'inconnu'
                );
                $url = url('/orders/' . $order->id);

                foreach ($recipients as $userId) {
                    $alerts[] = [
                        'recipient_user_id' => $userId,
                        'title' => $title,
                        'body' => $body,
                        'url' => $url,
                    ];
                }
            }

            return $alerts;
        } catch (\Throwable $e) {
            Log::warning('[IncorporationAlertService::receptionOverdueAlerts] ' . $e->getMessage(), [
                'exception' => get_class($e),
            ]);
            return [];
        }
    }

    /**
     * R3 - Alerte fin de financement credit-bail : echeance theorique
     * (withdrawal_start_date + financing_duration_months) dans J-30.
     * Destinataires : admin_sodeci.
     *
     * @return array<int, array{recipient_user_id:string,title:string,body:string,url:string}>
     */
    public function financingEndAlerts(): array
    {
        try {
            $today = CarbonImmutable::now(self::TZ)->startOfDay();
            $horizon = $today->addDays(30);

            $financings = Financing::query()
                ->where('mode', 'credit_bail')
                ->whereNotNull('withdrawal_start_date')
                ->whereNotNull('financing_duration_months')
                ->get()
                ->filter(function (Financing $f) use ($today, $horizon) {
                    $end = method_exists($f, 'theoreticalEndDate') && $f->theoreticalEndDate()
                        ? $f->theoreticalEndDate()
                        : CarbonImmutable::parse($f->withdrawal_start_date)
                            ->addMonths((int) $f->financing_duration_months);

                    return $end !== null
                        && $end->greaterThanOrEqualTo($today)
                        && $end->lessThanOrEqualTo($horizon);
                });

            if ($financings->isEmpty()) {
                return [];
            }

            $recipients = $this->recipientsByRole('admin_sodeci');
            if (empty($recipients)) {
                return [];
            }

            $alerts = [];
            foreach ($financings as $f) {
                $end = method_exists($f, 'theoreticalEndDate') && $f->theoreticalEndDate()
                    ? $f->theoreticalEndDate()
                    : CarbonImmutable::parse($f->withdrawal_start_date)
                        ->addMonths((int) $f->financing_duration_months);
                $daysLeft = (int) $today->diffInDays($end);

                $title = 'Fin de credit-bail dans ' . $daysLeft . ' jour(s)';
                $body = sprintf(
                    'Financement credit-bail %s : echeance theorique %s (sous 30 jours).',
                    $f->contract_number ?? substr((string) $f->id, 0, 8),
                    $end->format('d/m/Y')
                );
                $url = url('/financings/' . $f->id);

                foreach ($recipients as $userId) {
                    $alerts[] = [
                        'recipient_user_id' => $userId,
                        'title' => $title,
                        'body' => $body,
                        'url' => $url,
                    ];
                }
            }

            return $alerts;
        } catch (\Throwable $e) {
            Log::warning('[IncorporationAlertService::financingEndAlerts] ' . $e->getMessage(), [
                'exception' => get_class($e),
            ]);
            return [];
        }
    }

    /**
     * R4 - Alerte immatriculation en attente : Delivery validee depuis plus de
     * 15 jours sans Registration provisoire creee.
     * Destinataires : admin_sodeci.
     *
     * @return array<int, array{recipient_user_id:string,title:string,body:string,url:string}>
     */
    public function registrationPendingAlerts(): array
    {
        try {
            $cutoff = CarbonImmutable::now(self::TZ)->startOfDay()->subDays(15);

            $deliveries = Delivery::query()
                ->where('status', 'validated')
                ->whereNotNull('validated_at')
                ->where('validated_at', '<=', $cutoff->toDateTimeString())
                ->whereNotNull('vehicle_id')
                ->get();

            if ($deliveries->isEmpty()) {
                return [];
            }

            $vehicleIds = $deliveries->pluck('vehicle_id')->filter()->all();
            $vehiclesWithProvisional = Registration::query()
                ->where('type', 'provisional')
                ->whereIn('vehicle_id', $vehicleIds)
                ->pluck('vehicle_id')
                ->all();
            $vehiclesWithProvisional = array_flip($vehiclesWithProvisional);

            $pending = $deliveries->filter(function (Delivery $d) use ($vehiclesWithProvisional) {
                return !isset($vehiclesWithProvisional[$d->vehicle_id]);
            });

            if ($pending->isEmpty()) {
                return [];
            }

            $recipients = $this->recipientsByRole('admin_sodeci');
            if (empty($recipients)) {
                return [];
            }

            $alerts = [];
            foreach ($pending as $delivery) {
                $validated = CarbonImmutable::parse($delivery->validated_at);
                $days = (int) $validated->diffInDays(CarbonImmutable::now(self::TZ));
                $title = 'Immatriculation provisoire en attente';
                $body = sprintf(
                    'Reception validee le %s (il y a %d jour(s)) sans immatriculation provisoire enregistree.',
                    $validated->format('d/m/Y'),
                    $days
                );
                $url = url('/deliveries/' . $delivery->id);

                foreach ($recipients as $userId) {
                    $alerts[] = [
                        'recipient_user_id' => $userId,
                        'title' => $title,
                        'body' => $body,
                        'url' => $url,
                    ];
                }
            }

            return $alerts;
        } catch (\Throwable $e) {
            Log::warning('[IncorporationAlertService::registrationPendingAlerts] ' . $e->getMessage(), [
                'exception' => get_class($e),
            ]);
            return [];
        }
    }

    /**
     * Recupere les IDs des utilisateurs actifs portant le role Spatie passe.
     * Fallback silencieux si la table roles n'existe pas (retourne []).
     *
     * @return array<int, string>
     */
    private function recipientsByRole(string $role): array
    {
        try {
            return User::query()
                ->when(
                    Schema::hasColumn('users', 'is_active'),
                    fn ($q) => $q->where('is_active', true)
                )
                ->role($role)
                ->pluck('id')
                ->all();
        } catch (\Throwable $e) {
            Log::warning('[IncorporationAlertService::recipientsByRole] ' . $e->getMessage(), [
                'role' => $role,
            ]);
            return [];
        }
    }
}
