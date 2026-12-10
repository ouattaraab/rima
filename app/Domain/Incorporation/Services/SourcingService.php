<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Incorporation\Models\Sourcing;
use App\Domain\Incorporation\Models\SourcingOffer;
use App\Domain\User\Models\User;
use App\Domain\VehicleGrid\Models\GridModel;
use App\Providers\Phase2NotificationServiceProvider;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * F04 - Service métier Sourcing.
 *
 * Références CDC Phase 2 v1.0 (p.33) :
 *   RG-F04-01  Seules lignes Planifié accessibles ; ouverture → En préparation
 *   RG-F04-02  Modèle budgété + proposé conservés ; changement motivé
 *   RG-F04-03  Chaque modèle proposé appuyé d'offre/pro forma + fiche technique
 *   RG-F04-04  Écart prix calculé ; revalidation si > seuil PRM-05
 *   RG-F04-05  Validation en séance DLA-DCGFL-DBCG tracée par ligne
 *   RG-F04-06  Seules lignes validées par validateur DLA → lettre commande
 *   RG-F04-07  Quantité validée ≤ quantité programmée
 *   RG-F04-08  Modèle proposé = modèle Actif grille F41
 *
 * Contrôles :
 *   CT-F04-01  Changement modèle sans motif — BLOQUANT à saisie
 *   CT-F04-02  Pièces justificatives manquantes — BLOQUANT à soumission validation
 *   CT-F04-03  Prix retenu > budgétaire — ALERTE saisie + BLOQUANT au-delà seuil
 *   CT-F04-04  Date livraison concessionnaire > date cible DBCG — ALERTE
 *   CT-F04-05  Quantité validée > quantité programmée — BLOQUANT validation
 *   CT-F04-06  Validation validateur DLA absente — BLOQUANT génération commande (F05)
 *   CT-F04-07  Modèle hors grille / Inactif — BLOQUANT saisie
 */
class SourcingService
{
    /** Motifs CDC strictement énumérés pour un changement de modèle (CT-F04-01). */
    public const CHANGE_MOTIF_CODES = [
        'production_arretee' => 'Arrêt de production du modèle budgété',
        'disponibilite_insuffisante' => 'Disponibilité insuffisante chez les concessionnaires',
        'evolution_besoin' => 'Évolution du besoin (direction demandeuse)',
    ];

    /** Directions tenues d'être représentées à la séance de validation (RG-F04-05). */
    public const REQUIRED_SESSION_DIRECTIONS = ['DLA', 'DCGFL', 'DBCG'];

    public function __construct(protected PrmResolver $prm)
    {
    }

    /**
     * Crée un sourcing pour une program_line au statut 'planned'.
     * RG-F04-01 : la ligne passe immédiatement en 'in_preparation'.
     */
    public function create(ProgramLine $line, array $data): Sourcing
    {
        if ($line->status !== 'planned') {
            throw new RuntimeException("RG-F04-01 : la ligne de programme doit être au statut 'planned' (actuel : {$line->status}).");
        }
        if ($line->sourcing) {
            throw new RuntimeException("RG-F04-01 : un sourcing existe déjà pour cette ligne.");
        }

        return DB::transaction(function () use ($line, $data) {
            $sourcing = Sourcing::create(array_merge($data, [
                'program_line_id' => $line->id,
                'budgeted_model_code' => $line->budgeted_model_code,
                'retained_price' => 0, // sera mis à jour à la retention d'une offre
                'proposed_model_code' => $line->budgeted_model_code ?? 'A_DEFINIR',
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]));

            // RG-F04-01 : la ligne passe en préparation dès l'ouverture du sourcing.
            $line->update(['status' => 'in_preparation']);

            return $sourcing;
        });
    }

    /**
     * Enregistre une offre comparative.
     * RG-F04-03 : au moins offre/pro forma + fiche technique.
     * CT-F04-07 : modèle = modèle actif de la grille F41.
     */
    public function addOffer(Sourcing $sourcing, array $data, array $files = []): SourcingOffer
    {
        if ($sourcing->status !== 'draft') {
            throw new RuntimeException('Le sourcing est déjà validé, impossible d\'ajouter une offre.');
        }

        // CT-F04-07 + RG-F41-04/09 : modèle proposé doit être actif ET issu d'une grille validée.
        if (!empty($data['model_code'])) {
            $exists = GridModel::selectableForDownstream()->where('code', $data['model_code'])->exists();
            if (!$exists) {
                throw new RuntimeException("CT-F04-07 : le modèle {$data['model_code']} est absent d'une grille validée ou inactif. Demandez une évolution F41 avant de poursuivre.");
            }
        }

        $paths = [];
        foreach (['offer_path', 'pro_forma_path', 'technical_sheet_path'] as $key) {
            if (isset($files[$key]) && $files[$key]) {
                $paths[$key] = $files[$key]->store("sourcing/{$sourcing->id}", 'public');
            }
        }

        // RG-F04-03 : fiche technique ET (offre OU pro forma) obligatoires.
        $hasOfferOrProForma = !empty($paths['offer_path']) || !empty($paths['pro_forma_path']);
        $hasTechnicalSheet = !empty($paths['technical_sheet_path']);
        if (!$hasOfferOrProForma || !$hasTechnicalSheet) {
            throw new RuntimeException("RG-F04-03 : une fiche technique ET au moins une offre (ou pro forma) sont obligatoires pour chaque modèle proposé.");
        }

        return SourcingOffer::create(array_merge($data, $paths, [
            'sourcing_id' => $sourcing->id,
            'is_retained' => false,
            'created_by' => Auth::id(),
        ]));
    }

    public function updateOffer(SourcingOffer $offer, array $data, array $files = []): SourcingOffer
    {
        $paths = [];
        foreach (['offer_path', 'pro_forma_path', 'technical_sheet_path'] as $key) {
            if (isset($files[$key]) && $files[$key]) {
                $paths[$key] = $files[$key]->store("sourcing/{$offer->sourcing_id}", 'public');
            }
        }
        $offer->update(array_merge($data, $paths));
        return $offer;
    }

    /**
     * Marque une offre comme retenue (CT-F04-03 / CT-F04-04 / RG-F04-02 / RG-F04-08).
     *
     * @param array $retentionData Données saisies à la retention : change_motif_code (si changement),
     *                             change_motif (texte libre optionnel).
     */
    public function retainOffer(SourcingOffer $offer, array $retentionData = []): void
    {
        $sourcing = $offer->sourcing;

        // CT-F04-07 : vérifier à nouveau le modèle actif au moment de la retention.
        $grid = GridModel::where('code', $offer->model_code)
            ->where('status', 'active')
            ->first();
        if (!$grid) {
            throw new RuntimeException("CT-F04-07 / RG-F04-08 : le modèle {$offer->model_code} n'est plus actif dans la grille F41.");
        }

        // CT-F04-01 / RG-F04-02 : si le modèle proposé diffère du modèle budgété,
        // un motif strict (3 valeurs CDC) est obligatoire.
        $isModelChange = $offer->model_code !== $sourcing->budgeted_model_code;
        $changeCode = $retentionData['change_motif_code'] ?? null;
        $changeText = $retentionData['change_motif'] ?? null;

        if ($isModelChange) {
            if (empty($changeCode) || !array_key_exists($changeCode, self::CHANGE_MOTIF_CODES)) {
                $allowed = implode(', ', array_keys(self::CHANGE_MOTIF_CODES));
                throw new RuntimeException(
                    "CT-F04-01 : changement du modèle budgété ({$sourcing->budgeted_model_code}) "
                    . "vers {$offer->model_code} — un motif codifié est obligatoire ({$allowed})."
                );
            }
        } else {
            // Pas de changement → pas de motif imposé.
            $changeCode = null;
            $changeText = null;
        }

        DB::transaction(function () use ($offer, $sourcing, $changeCode, $changeText) {
            SourcingOffer::where('sourcing_id', $sourcing->id)
                ->where('id', '!=', $offer->id)
                ->update(['is_retained' => false]);

            $offer->update(['is_retained' => true]);

            $variance = $this->computePriceVariance(
                (float) $offer->price_ht,
                (float) ($sourcing->programLine->unit_budget ?? 0)
            );

            $announcedDate = $sourcing->announced_delivery_date
                ?? ($offer->delivery_lead_weeks ? now()->addWeeks($offer->delivery_lead_weeks)->toDateString() : null);

            // CT-F04-04 : écart calendrier (date annoncée − date cible DBCG).
            $deliveryVariance = null;
            if ($announcedDate && $sourcing->programLine?->desired_delivery_date) {
                $target = Carbon::parse($sourcing->programLine->desired_delivery_date);
                $announced = Carbon::parse($announcedDate);
                $deliveryVariance = $target->diffInDays($announced, false); // positif = retard
            }

            $sourcing->update([
                'proposed_model_code' => $offer->model_code,
                'dealer_id' => $offer->dealer_id,
                'retained_price' => $offer->price_ht,
                'budgetary_price_variance' => $variance,
                'announced_delivery_date' => $announcedDate,
                'target_delivery_variance_days' => $deliveryVariance,
                'warranty_duration' => $offer->warranty_duration_months,
                'warranty_km' => $offer->warranty_km,
                'options_json' => $offer->options_json,
                'change_motif' => $changeText,
                'change_motif_code' => $changeCode,
            ]);

            // CT-F04-03 : alerte DBCG si écart prix > seuil PRM-05.
            $threshold = $this->prm->priceVarianceThresholdPercent();
            if ($variance !== null && abs($variance) > $threshold) {
                $this->notifyPriceVariance($sourcing->fresh(), $variance, $threshold);
            }

            // CT-F04-04 : alerte DLA + DBCG si date livraison > date cible.
            if ($deliveryVariance !== null && $deliveryVariance > 0) {
                $this->notifyDeliveryDelay($sourcing->fresh(), (int) $deliveryVariance);
            }
        });
    }

    protected function computePriceVariance(float $retained, float $budget): ?float
    {
        if ($budget <= 0) {
            return null;
        }
        return round((($retained - $budget) / $budget) * 100, 2);
    }

    /**
     * Valide un sourcing — action du validateur DLA à l'issue de la séance DLA-DCGFL-DBCG.
     *
     * Vérifie successivement :
     *   RG-F04-03 : nombre d'offres comparatives ≥ PRM-06
     *   une offre retenue et une seule
     *   RG-F04-05 : au moins 1 participant par direction (DLA, DCGFL, DBCG)
     *   RG-F04-06 : si écart prix > seuil, justification hiérarchique saisie
     *   RG-F04-07 / CT-F04-05 : quantité validée ≤ quantité programmée
     *
     * À la validation :
     *   - Sourcing passe 'validated'
     *   - Program_line reste 'in_preparation' ; l'éligibilité F05 est portée par sourcing.status='validated' (RG-F04-06)
     *   - Notifications validateur DLA + DBCG (CDC notif #1)
     */
    public function validateSourcing(Sourcing $sourcing, array $data): Sourcing
    {
        $offers = $sourcing->offers;
        $min = $this->prm->minComparativeOffers();

        // RG-F04-03 : minimum d'offres comparatives.
        if ($offers->count() < $min) {
            throw new RuntimeException("RG-F04-03 : {$offers->count()} offre(s) saisie(s), minimum requis : {$min}.");
        }

        // Exactement 1 offre retenue.
        $retained = $offers->where('is_retained', true);
        if ($retained->count() !== 1) {
            throw new RuntimeException("RG-F04-03 : une et une seule offre doit être retenue (actuel : {$retained->count()}).");
        }

        // RG-F04-05 : séance tripartite — chaque direction doit avoir au moins 1 représentant.
        $participants = $data['validation_participants'] ?? [];
        $this->enforceTripartiteSession($participants);

        // RG-F04-06 : justification hiérarchique si écart > seuil.
        $variance = (float) ($sourcing->budgetary_price_variance ?? 0);
        $threshold = $this->prm->priceVarianceThresholdPercent();
        if (abs($variance) > $threshold && empty($data['supervisor_approval_motif'])) {
            throw new RuntimeException("RG-F04-06 : écart prix de {$variance}% dépasse le seuil ±{$threshold}%. Une justification signée par un supérieur hiérarchique est obligatoire.");
        }

        // RG-F04-07 / CT-F04-05 : quantité validée ≤ quantité programmée.
        $validatedQty = (int) ($data['validated_quantity'] ?? 0);
        $programmedQty = (int) ($sourcing->programLine->quantity ?? 0);
        if ($validatedQty < 1) {
            throw new RuntimeException("RG-F04-07 : la quantité validée est obligatoire et doit être ≥ 1.");
        }
        if ($validatedQty > $programmedQty) {
            throw new RuntimeException("CT-F04-05 : quantité validée ({$validatedQty}) supérieure à la quantité programmée ({$programmedQty}).");
        }

        $result = DB::transaction(function () use ($sourcing, $data, $participants, $validatedQty) {
            $sourcing->update([
                'status' => 'validated',
                'validated_by' => Auth::id(),
                'validated_at' => now(),
                'validated_quantity' => $validatedQty,
                'validation_session_date' => $data['validation_session_date'] ?? now()->toDateString(),
                'validation_participants' => $this->normalizeParticipants($participants),
                'comparison_notes' => $data['comparison_notes'] ?? null,
            ]);

            // RG-F04-06 : la ligne reste au statut 'in_preparation' (défini par RG-F04-01 à la
            // création du sourcing). L'éligibilité à la lettre de commande (F05) est déterminée
            // par le statut du sourcing lui-même (= 'validated') et contrôlée côté OrderService.
            return $sourcing->fresh();
        });

        // CDC Notif #1 : décision validation → validateur DLA + DBCG (gestionnaire + validateur).
        $this->notifySourcingValidated($result);

        return $result;
    }

    /**
     * RG-F04-05 — vérifie qu'au moins un participant représente chacune des 3 directions.
     *
     * Chaque participant doit être une entrée soit :
     *   - { user_id, direction }   (structure stricte attendue par le form request)
     *   - string (nom libre — toléré uniquement si direction peut être déduite autrement : refusé ici)
     */
    protected function enforceTripartiteSession(array $participants): void
    {
        $byDirection = [];
        foreach ($participants as $p) {
            if (is_array($p) && !empty($p['direction'])) {
                $dir = strtoupper(trim($p['direction']));
                $byDirection[$dir] = ($byDirection[$dir] ?? 0) + 1;
            }
        }

        $missing = [];
        foreach (self::REQUIRED_SESSION_DIRECTIONS as $required) {
            if (empty($byDirection[$required])) {
                $missing[] = $required;
            }
        }

        if (!empty($missing)) {
            throw new RuntimeException(
                "RG-F04-05 : la séance de validation doit réunir DLA, DCGFL et DBCG. "
                . "Direction(s) non représentée(s) : " . implode(', ', $missing) . "."
            );
        }
    }

    /**
     * Normalise les participants pour stockage JSON — on garde user_id, nom et direction.
     */
    protected function normalizeParticipants(array $participants): array
    {
        $normalized = [];
        foreach ($participants as $p) {
            if (!is_array($p)) {
                continue;
            }
            $normalized[] = [
                'user_id' => $p['user_id'] ?? null,
                'name' => $p['name'] ?? null,
                'direction' => isset($p['direction']) ? strtoupper(trim($p['direction'])) : null,
            ];
        }
        return $normalized;
    }

    protected function notifySourcingValidated(Sourcing $sourcing): void
    {
        $line = $sourcing->programLine;
        Phase2NotificationServiceProvider::writeDbNotifications(
            roles: ['validateur_dla', 'agent_dbcg', 'validateur_dbcg'],
            type: 'f04.sourcing_validated',
            title: "Sourcing validé : {$line?->equipment_code}",
            body: 'Le sourcing de la ligne '
                . ($line?->equipment_code ?? '—')
                . ' est validé (modèle ' . $sourcing->proposed_model_code
                . ', prix ' . number_format((float) $sourcing->retained_price, 0, ',', ' ')
                . ' FCFA). La ligne peut entrer en lettre de commande.',
            data: [
                'sourcing_id' => $sourcing->id,
                'program_line_id' => $sourcing->program_line_id,
                'url' => url("/f04/{$sourcing->id}"),
            ],
        );
    }

    protected function notifyPriceVariance(Sourcing $sourcing, float $variance, float $threshold): void
    {
        $line = $sourcing->programLine;
        $sign = $variance >= 0 ? '+' : '';
        Phase2NotificationServiceProvider::writeDbNotifications(
            roles: ['agent_dbcg', 'validateur_dbcg'],
            type: 'f04.sourcing_price_variance_alert',
            title: "Écart prix sourcing : {$line?->equipment_code}",
            body: "Écart prix retenu vs budgétaire : {$sign}"
                . number_format($variance, 2)
                . "% sur ligne {$line?->equipment_code} (seuil CDC ±{$threshold}%). "
                . 'Justification hiérarchique nécessaire à la validation. (CT-F04-03)',
            data: [
                'sourcing_id' => $sourcing->id,
                'variance_percent' => $variance,
                'threshold_percent' => $threshold,
                'url' => url("/f04/{$sourcing->id}"),
            ],
        );
    }

    protected function notifyDeliveryDelay(Sourcing $sourcing, int $delayDays): void
    {
        $line = $sourcing->programLine;
        $target = $line?->desired_delivery_date?->format('d/m/Y') ?? '—';
        $announced = $sourcing->announced_delivery_date?->format('d/m/Y') ?? '—';
        Phase2NotificationServiceProvider::writeDbNotifications(
            roles: ['agent_dla', 'validateur_dla', 'agent_dbcg', 'validateur_dbcg'],
            type: 'f04.sourcing_delivery_delay_alert',
            title: "Retard calendrier sourcing : {$line?->equipment_code}",
            body: "Ligne {$line?->equipment_code} : date cible DBCG {$target}, date annoncée concessionnaire {$announced}. "
                . "Retard de {$delayDays} jour(s). (CT-F04-04)",
            data: [
                'sourcing_id' => $sourcing->id,
                'delay_days' => $delayDays,
                'url' => url("/f04/{$sourcing->id}"),
            ],
        );
    }

    public function deleteOffer(SourcingOffer $offer): void
    {
        if ($offer->sourcing->status !== 'draft') {
            throw new RuntimeException('Impossible de supprimer une offre d\'un sourcing validé.');
        }
        if ($offer->is_retained) {
            throw new RuntimeException('Impossible de supprimer l\'offre retenue. Retenez d\'abord une autre offre.');
        }
        $offer->delete();
    }

    /**
     * Retourne les utilisateurs disponibles pour la séance de validation,
     * groupés par direction CDC (DLA, DCGFL, DBCG).
     *
     * @return array<string, \Illuminate\Support\Collection<User>>
     */
    public function sessionCandidates(): array
    {
        $byDirection = [];
        $map = [
            'DLA' => ['agent_dla', 'validateur_dla'],
            'DCGFL' => ['agent_dcgfl', 'validateur_dcgfl'],
            'DBCG' => ['agent_dbcg', 'validateur_dbcg'],
        ];
        foreach ($map as $direction => $roles) {
            $byDirection[$direction] = User::role($roles)
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(['id', 'last_name', 'first_name', 'username']);
        }
        return $byDirection;
    }
}
