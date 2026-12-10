<?php

namespace App\Providers;

use App\Domain\Audit\Observers\AuditableEntityObserver;
use App\Domain\Incorporation\Models\Delivery;
use App\Domain\Incorporation\Models\DeliveryReserve;
use App\Domain\Incorporation\Models\Financing;
use App\Domain\Incorporation\Models\Order;
use App\Domain\Incorporation\Models\OrderVersion;
use App\Domain\Incorporation\Models\OutOfBudgetRequest;
use App\Domain\Incorporation\Models\Program;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Incorporation\Models\ProgramRevision;
use App\Domain\Incorporation\Models\Registration;
use App\Domain\Incorporation\Models\Sourcing;
use App\Domain\Incorporation\Models\SourcingOffer;
use App\Domain\Notification\Notifications\Phase2\DeliveryHasReserves;
use App\Domain\Notification\Notifications\Phase2\DeliveryReceived;
use App\Domain\Notification\Notifications\Phase2\OrderSent;
use App\Domain\Notification\Notifications\Phase2\OutOfBudgetRejected;
use App\Domain\Notification\Notifications\Phase2\OutOfBudgetSubmitted;
use App\Domain\Notification\Notifications\Phase2\OutOfBudgetValidated;
use App\Domain\Notification\Notifications\Phase2\ProgramValidated;
use App\Domain\Referential\Models\Referential;
use App\Domain\Referential\Models\ReferentialValue;
use App\Domain\User\Models\User;
use App\Domain\Vehicle\Models\VehiclePhoto;
use App\Domain\VehicleGrid\Models\Grid;
use App\Domain\VehicleGrid\Models\GridModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Service provider dédié Phase 2 :
 * - câble l'observer d'audit sur toutes les entités métier Phase 2
 * - câble les observers "notifications" qui envoient les alertes aux bons destinataires
 *   quand le statut d'une entité change
 *
 * Enregistré dans bootstrap/providers.php — ne touche pas à AppServiceProvider.
 */
class Phase2NotificationServiceProvider extends ServiceProvider
{
    /**
     * Entités métier dont toutes les écritures passent au journal d'audit.
     */
    protected array $auditedEntities = [
        Program::class,
        ProgramLine::class,
        ProgramRevision::class,
        OutOfBudgetRequest::class,
        Sourcing::class,
        SourcingOffer::class,
        Order::class,
        OrderVersion::class,
        Financing::class,
        Delivery::class,
        DeliveryReserve::class,
        Registration::class,
        VehiclePhoto::class,
        Grid::class,
        GridModel::class,
        Referential::class,
        ReferentialValue::class,
    ];

    public function boot(): void
    {
        $this->registerAuditObservers();
        $this->registerNotificationObservers();
    }

    protected function registerAuditObservers(): void
    {
        foreach ($this->auditedEntities as $model) {
            if (class_exists($model)) {
                $model::observe(AuditableEntityObserver::class);
            }
        }
    }

    protected function registerNotificationObservers(): void
    {
        // Program validé → notifier DLA
        Program::updated(function (Program $program): void {
            if ($program->wasChanged('status') && $program->status === 'validated') {
                self::notifyRoles(['agent_dla', 'validateur_dla'], new ProgramValidated($program));
            }
        });

        // OutOfBudgetRequest — selon état cible (RG-F03-04 / RG-F03-07).
        // Lot 3 F03 : ecriture directe en table `notifications` (meme mecanique
        // que notifyDbcgOfDcgflDecision), car la table custom du projet ne peut
        // PAS etre peuplee par le canal 'database' standard de Laravel.
        OutOfBudgetRequest::updated(function (OutOfBudgetRequest $request): void {
            if (!$request->wasChanged('state')) {
                return;
            }

            $amount = (float) ($request->unit_estimate ?? 0) * (int) ($request->quantity ?? 1);

            switch ($request->state) {
                case 'submitted':
                    // CDC RG-F03-04 : la soumission notifie le Validateur DBCG ET le DCGFL
                    // de maniere INCONDITIONNELLE (aucun seuil CDC ne prive le DCGFL).
                    $roles = ['agent_dbcg', 'validateur_dbcg', 'agent_dcgfl', 'validateur_dcgfl'];
                    self::writeDbNotifications(
                        roles: $roles,
                        type: 'f03.out_of_budget_submitted',
                        title: "Demande hors budget {$request->request_number} soumise",
                        body: 'Une demande hors budget de '
                            . number_format($amount, 0, ',', ' ')
                            . " FCFA ({$request->nature}, motif {$request->motif}) attend validation.",
                        data: [
                            'request_id'     => $request->id,
                            'request_number' => $request->request_number,
                            'url'            => url("/f03/{$request->id}"),
                        ],
                    );
                    break;
                case 'validated':
                    if ($request->created_by) {
                        self::writeDbNotificationsForUser(
                            userId: $request->created_by,
                            type: 'f03.out_of_budget_validated',
                            title: "Demande hors budget {$request->request_number} validee",
                            body: "Votre demande hors budget {$request->request_number} a ete validee. Une ligne de programme sera creee.",
                            data: [
                                'request_id'     => $request->id,
                                'request_number' => $request->request_number,
                                'url'            => url("/f03/{$request->id}"),
                            ],
                        );
                    }
                    break;
                case 'rejected':
                    if ($request->created_by) {
                        $motif = $request->dbcg_decision_motif ?: 'Non precise';
                        self::writeDbNotificationsForUser(
                            userId: $request->created_by,
                            type: 'f03.out_of_budget_rejected',
                            title: "Demande hors budget {$request->request_number} rejetee",
                            body: "Votre demande hors budget {$request->request_number} a ete rejetee. Motif : {$motif}",
                            data: [
                                'request_id'     => $request->id,
                                'request_number' => $request->request_number,
                                'motif'          => $motif,
                                'url'            => url("/f03/{$request->id}"),
                            ],
                        );
                    }
                    break;
                case 'complement_requested':
                    if ($request->created_by) {
                        $notes = $request->dbcg_availability_notes ?: 'Non precise';
                        self::writeDbNotificationsForUser(
                            userId: $request->created_by,
                            type: 'f03.out_of_budget_complement_requested',
                            title: "Complement demande : {$request->request_number}",
                            body: "La DBCG demande des complements sur votre demande {$request->request_number}. {$notes}",
                            data: [
                                'request_id'     => $request->id,
                                'request_number' => $request->request_number,
                                'notes'          => $notes,
                                'url'            => url("/f03/{$request->id}"),
                            ],
                        );
                    }
                    break;
                case 'reported':
                    if ($request->created_by) {
                        $motif = $request->dbcg_decision_motif ?: 'Non precise';
                        $when = $request->reexamination_date?->format('d/m/Y') ?? '-';
                        self::writeDbNotificationsForUser(
                            userId: $request->created_by,
                            type: 'f03.out_of_budget_reported',
                            title: "Demande {$request->request_number} reportee",
                            body: "Votre demande {$request->request_number} est reportee au {$when}. Motif : {$motif}",
                            data: [
                                'request_id'         => $request->id,
                                'request_number'     => $request->request_number,
                                'reexamination_date' => $when,
                                'motif'              => $motif,
                                'url'                => url("/f03/{$request->id}"),
                            ],
                        );
                    }
                    break;
            }
        });

        // F04 — la notification « sourcing validé » (CDC §F04 notif #1) est émise
        // explicitement par SourcingService::validateSourcing() via writeDbNotifications
        // afin de pouvoir cibler les 3 destinataires CDC (validateur_dla + agent_dbcg +
        // validateur_dbcg) via le schéma custom `notifications` du projet.
        // Les alertes CT-F04-03 (prix) et CT-F04-04 (calendrier) sont également émises
        // depuis le service à la retention d'une offre. Aucun observer nécessaire ici.

        // Order envoyé → DFC + DCGFL
        Order::updated(function (Order $order): void {
            if ($order->wasChanged('status') && $order->status === 'sent') {
                self::notifyRoles(['agent_dfc', 'agent_dcgfl'], new OrderSent($order));
            }
        });

        // Delivery validée → DLA + DFC + DBCG
        Delivery::updated(function (Delivery $delivery): void {
            if ($delivery->wasChanged('status') && $delivery->status === 'validated') {
                self::notifyRoles(
                    ['agent_dla', 'validateur_dla', 'agent_dfc', 'agent_dbcg'],
                    new DeliveryReceived($delivery)
                );
            }
        });

        // DeliveryReserve bloquante → DLA
        DeliveryReserve::created(function (DeliveryReserve $reserve): void {
            if ($reserve->severity === 'blocker') {
                self::notifyRoles(['agent_dla', 'validateur_dla'], new DeliveryHasReserves($reserve));
            }
        });
    }

    protected static function notifyRoles(array $roles, object $notification): void
    {
        try {
            $users = User::role($roles)->get();
            if ($users->isNotEmpty()) {
                Notification::send($users, $notification);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    protected static function notifyUser(string $userId, object $notification): void
    {
        $user = User::find($userId);
        if ($user) {
            $user->notify($notification);
        }
    }

    /**
     * Lot 3 F03 : ecrit des notifications directement dans la table `notifications`
     * custom du projet (schema : id, user_id, type, title, message, data, read_at,
     * created_at, updated_at) pour un ensemble de roles.
     * Contourne la queue Laravel et le channel 'database' standard qui ne collent
     * pas au schema custom.
     */
    public static function writeDbNotifications(array $roles, string $type, string $title, string $body, array $data = []): void
    {
        DB::afterCommit(function () use ($roles, $type, $title, $body, $data) {
            try {
                $recipients = User::role($roles)->get();
                if ($recipients->isEmpty()) {
                    return;
                }
                $now = now();
                $rows = $recipients->map(fn ($u) => [
                    'id'         => (string) Str::uuid7(),
                    'user_id'    => $u->id,
                    'type'       => $type,
                    'title'      => $title,
                    'message'    => $body,
                    'data'       => json_encode($data),
                    'read_at'    => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();
                DB::table('notifications')->insert($rows);
            } catch (\Throwable $e) {
                Log::error('[Phase2Notif] Echec ecriture notifications (roles)', [
                    'type'  => $type,
                    'error' => $e->getMessage(),
                ]);
            }
        });
    }

    /**
     * Lot 3 F03 : variante pour un utilisateur unique (demandeur).
     */
    public static function writeDbNotificationsForUser(string $userId, string $type, string $title, string $body, array $data = []): void
    {
        DB::afterCommit(function () use ($userId, $type, $title, $body, $data) {
            try {
                $now = now();
                DB::table('notifications')->insert([
                    'id'         => (string) Str::uuid7(),
                    'user_id'    => $userId,
                    'type'       => $type,
                    'title'      => $title,
                    'message'    => $body,
                    'data'       => json_encode($data),
                    'read_at'    => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } catch (\Throwable $e) {
                Log::error('[Phase2Notif] Echec ecriture notification (user)', [
                    'type'    => $type,
                    'user_id' => $userId,
                    'error'   => $e->getMessage(),
                ]);
            }
        });
    }

    protected static function signatureThresholdFCFA(): float
    {
        try {
            $prm = app(\App\Domain\Incorporation\Services\PrmResolver::class);
            return (float) $prm->signatureThresholdMillion() * 1_000_000;
        } catch (\Throwable) {
            return 10_000_000.0;
        }
    }
}
