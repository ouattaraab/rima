<?php

namespace App\Domain\Vehicle\Services;

use App\Domain\Vehicle\Events\VehicleStatusChanged;
use App\Domain\Vehicle\Models\Vehicle;
use App\Domain\Vehicle\Models\VehicleHistory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Machine d'etats des 8 statuts vehicule (CDC §VI).
 *
 * Transitions autorisees :
 *   Planifie       → EnPreparation | Annule
 *   EnPreparation  → Commande | Annule
 *   Commande       → Disponible | Annule
 *   Disponible     → EnService | Annule
 *   EnService      → EnSortie
 *   EnSortie       → Sorti
 *   Sorti          → (terminal, aucune transition)
 *   Annule         → (terminal, aucune transition)
 *
 * Toute transition non listee est refusee par canTransition() et leve
 * une InvalidArgumentException dans transition().
 */
class VehicleStatusTransitionService
{
    public const STATUS_PLANNED = 'Planifie';
    public const STATUS_IN_PREPARATION = 'EnPreparation';
    public const STATUS_ORDERED = 'Commande';
    public const STATUS_AVAILABLE = 'Disponible';
    public const STATUS_IN_SERVICE = 'EnService';
    public const STATUS_EXITING = 'EnSortie';
    public const STATUS_EXITED = 'Sorti';
    public const STATUS_CANCELLED = 'Annule';

    public const ALL_STATUSES = [
        self::STATUS_PLANNED,
        self::STATUS_IN_PREPARATION,
        self::STATUS_ORDERED,
        self::STATUS_AVAILABLE,
        self::STATUS_IN_SERVICE,
        self::STATUS_EXITING,
        self::STATUS_EXITED,
        self::STATUS_CANCELLED,
    ];

    /**
     * Carte des transitions autorisees : from => [to, ...]
     */
    protected const TRANSITIONS = [
        self::STATUS_PLANNED        => [self::STATUS_IN_PREPARATION, self::STATUS_CANCELLED],
        self::STATUS_IN_PREPARATION => [self::STATUS_ORDERED, self::STATUS_CANCELLED],
        self::STATUS_ORDERED        => [self::STATUS_AVAILABLE, self::STATUS_CANCELLED],
        self::STATUS_AVAILABLE      => [self::STATUS_IN_SERVICE, self::STATUS_CANCELLED],
        self::STATUS_IN_SERVICE     => [self::STATUS_EXITING],
        self::STATUS_EXITING        => [self::STATUS_EXITED],
        self::STATUS_EXITED         => [],
        self::STATUS_CANCELLED      => [],
    ];

    /**
     * Teste si la transition depuis l'etat courant du vehicule vers $toStatus est autorisee.
     */
    public function canTransition(Vehicle $vehicle, string $toStatus): bool
    {
        if (!in_array($toStatus, self::ALL_STATUSES, true)) {
            return false;
        }

        $current = $vehicle->current_status ?? self::STATUS_PLANNED;
        $allowed = self::TRANSITIONS[$current] ?? [];
        return in_array($toStatus, $allowed, true);
    }

    /**
     * Applique la transition : met a jour current_status, historise, emet event.
     *
     * @param array $context Donnees contextuelles (motif, piece jointe, etc.) incluses dans l'historique
     * @throws InvalidArgumentException si transition interdite
     */
    public function transition(Vehicle $vehicle, string $toStatus, array $context = []): void
    {
        $from = $vehicle->current_status;

        if (!$this->canTransition($vehicle, $toStatus)) {
            throw new InvalidArgumentException(
                sprintf("Transition interdite : %s -> %s", $from ?? 'null', $toStatus)
            );
        }

        $changedBy = $context['changed_by'] ?? Auth::id();

        DB::transaction(function () use ($vehicle, $from, $toStatus, $context, $changedBy) {
            $vehicle->current_status = $toStatus;
            $vehicle->save();

            VehicleHistory::create([
                'vehicle_id' => $vehicle->id,
                'action' => 'status_changed',
                'changed_by' => $changedBy,
                'old_values' => ['current_status' => $from],
                'new_values' => ['current_status' => $toStatus],
                'comment' => $context['comment'] ?? sprintf('Transition %s -> %s', $from ?? 'null', $toStatus),
            ]);

            VehicleStatusChanged::dispatch($vehicle, $from, $toStatus, $context, $changedBy);
        });
    }

    /**
     * Retourne les transitions disponibles depuis l'etat courant.
     * @return string[]
     */
    public function availableTransitions(Vehicle $vehicle): array
    {
        $current = $vehicle->current_status ?? self::STATUS_PLANNED;
        return self::TRANSITIONS[$current] ?? [];
    }

    public function isTerminal(Vehicle $vehicle): bool
    {
        return empty($this->availableTransitions($vehicle));
    }
}
