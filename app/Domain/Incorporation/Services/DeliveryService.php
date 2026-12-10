<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\Delivery;
use App\Domain\Incorporation\Models\DeliveryDamage;
use App\Domain\Incorporation\Models\DeliveryReserve;
use App\Domain\Incorporation\Models\OrderLine;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\User\Models\User;
use App\Domain\Vehicle\Models\Vehicle;
use App\Domain\Vehicle\Models\VehiclePhoto;
use App\Domain\Vehicle\Services\VehicleStatusTransitionService;
use App\Domain\Vehicle\Services\VehicleTagService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * F07 — Disponibilité, réception et contrôle de conformité (CDC PRIMA Phase 2 §5.7).
 *
 * BPMN :
 *   Concessionnaire → Avis de disponibilité → Gestionnaire DLA
 *   Gestionnaire DLA → Communique lieu livraison
 *   Concessionnaire → Livre le véhicule + documents
 *   Gestionnaire DLA + garage SIVE (autos) → Contrôle de conformité
 *   Gestionnaire DLA → Saisit les caractéristiques réelles + photos (F09)
 *   Décrit réserves + joint photos si écart / dommage
 *   Valide la fiche → Véhicule passe Disponible → notif DBCG/DFC
 *
 * Règles de gestion :
 *   RG-F07-01  Réception sur une ligne commandée (pas hors commande)
 *   RG-F07-02  N° châssis unique dans PRIMA
 *   RG-F07-03  Date réception obligatoire
 *   RG-F07-04  Comparer réel vs commande vs grille + signaler écarts
 *   RG-F07-05  Non-conformité ou dommage → réserve décrite + photographiée
 *   RG-F07-06  Validation → véhicule passe statut Disponible
 *
 * Contrôles :
 *   CT-F07-01  Châssis déjà existant → BLOQUE saisie
 *   CT-F07-02  Documents administratifs obligatoires → BLOQUE validation
 *   CT-F07-03  Photos F09 incomplètes → BLOQUE validation
 *   CT-F07-04  Écart modèle/caractéristiques → avertissement + réserve obligatoire
 *   CT-F07-05  Dommage signalé sans réserve + images → BLOQUE validation
 */
class DeliveryService
{
    /** Vues photos F09 minimum requises (CT-F07-03). */
    public const REQUIRED_PHOTO_VIEWS = [
        'front' => 'Face avant',
        'rear' => 'Face arrière',
        'left_side' => 'Côté gauche',
        'right_side' => 'Côté droit',
        'dashboard' => 'Tableau de bord',
        'vin_plate' => 'Plaque VIN / châssis',
    ];

    public function __construct(
        protected ConformityCheckService $conformity,
        protected DocumentsChecklistService $documents,
        protected VehicleStatusTransitionService $statusService,
        protected VehicleTagService $tagService,
    ) {
    }

    /**
     * BPMN étape 1 : concessionnaire informe la DLA de la disponibilité.
     * Pré-création : on marque juste la date + on notifie.
     */
    public function notifyAvailability(ProgramLine $programLine, string $notifiedDate): Delivery
    {
        if ($programLine->status !== 'in_preparation') {
            throw new RuntimeException('Ligne de programme pas en préparation.');
        }
        $delivery = $programLine->delivery;
        if (!$delivery) {
            $delivery = Delivery::create([
                'program_line_id' => $programLine->id,
                'availability_notified_date' => $notifiedDate,
                'availability_notified_by' => Auth::id(),
                'delivery_date' => $notifiedDate,
                'delivery_bl_number' => 'EN_ATTENTE',
                'status' => 'draft',
                'created_by' => Auth::id(),
            ]);
        } else {
            $delivery->update([
                'availability_notified_date' => $notifiedDate,
                'availability_notified_by' => Auth::id(),
            ]);
        }
        $this->notifyAvailable($delivery);
        return $delivery->fresh();
    }

    /**
     * Crée une fiche réception sur une program_line en statut in_preparation.
     *
     * CT-F07-01 : rejette tout de suite si le châssis existe déjà (unique DB + check service).
     */
    public function create(ProgramLine $programLine, array $data): Delivery
    {
        // RG-F07-01 : fiche sur une ligne commandée
        if ($programLine->status !== 'in_preparation') {
            throw new RuntimeException('RG-F07-01 : la ligne de programme doit être en préparation (statut actuel : ' . $programLine->status . ').');
        }
        if ($programLine->delivery && $programLine->delivery->status === 'validated') {
            throw new RuntimeException('Une fiche réception validée existe déjà pour cette ligne.');
        }

        // CT-F07-01 : rejet préventif à la saisie
        if (!empty($data['chassis_number'])) {
            $this->assertChassisUnique($data['chassis_number']);
        }

        return DB::transaction(function () use ($programLine, $data) {
            // Réutilise une fiche existante (ex: issue d'un avis de dispo) sinon crée
            $delivery = $programLine->delivery;
            if ($delivery) {
                $delivery->fill(array_merge($data, ['program_line_id' => $programLine->id]));
                $delivery->save();
            } else {
                $delivery = Delivery::create(array_merge($data, [
                    'program_line_id' => $programLine->id,
                    'status' => 'draft',
                    'created_by' => Auth::id(),
                ]));
            }

            $report = $this->conformity->check($delivery);
            $delivery->conformity_variances = $report;
            $delivery->save();

            return $delivery->fresh();
        });
    }

    /**
     * Met à jour la fiche réception (draft).
     * CT-F07-01 : check châssis si modifié.
     */
    public function update(Delivery $delivery, array $data): Delivery
    {
        if ($delivery->status !== 'draft') {
            throw new RuntimeException('Seule une fiche en brouillon peut être modifiée.');
        }

        if (!empty($data['chassis_number']) && $data['chassis_number'] !== $delivery->chassis_number) {
            $this->assertChassisUnique($data['chassis_number'], $delivery->id);
        }

        return DB::transaction(function () use ($delivery, $data) {
            $delivery->fill($data);
            $delivery->save();
            $report = $this->conformity->check($delivery);
            $delivery->conformity_variances = $report;
            $delivery->save();
            return $delivery->fresh();
        });
    }

    /**
     * Valide la fiche réception → crée le véhicule, bascule la ligne, notifie.
     *
     * CT-F07-01 : châssis unique
     * CT-F07-02 : documents administratifs obligatoires (checklist par catégorie)
     * CT-F07-03 : photos F09 complètes
     * CT-F07-04 : réserve obligatoire si écart conformité
     * CT-F07-05 : dommages avec photos obligatoires
     * RG-F07-02 : châssis obligatoire et unique
     * RG-F07-06 : véhicule passe Disponible
     */
    public function validateDelivery(Delivery $delivery): Delivery
    {
        if ($delivery->status === 'validated') {
            throw new RuntimeException('Fiche réception déjà validée.');
        }

        // RG-F07-02 : châssis obligatoire et unique
        if (!$delivery->chassis_number) {
            throw new RuntimeException('RG-F07-02 : le numéro de châssis est obligatoire pour valider la réception.');
        }
        $this->assertChassisUnique($delivery->chassis_number, $delivery->id);

        $programLine = $delivery->programLine;
        $nature = $programLine?->nature ?? 'Vehicule';

        // SIVE obligatoire pour autos
        if ($nature === 'Vehicule' && !$delivery->sive_control_done) {
            throw new RuntimeException('Le contrôle SIVE est obligatoire pour les véhicules autos avant validation.');
        }

        // CT-F07-02 : documents administratifs obligatoires
        $missing = $this->documents->missing($delivery);
        if (!empty($missing)) {
            throw new RuntimeException('CT-F07-02 : documents obligatoires manquants : ' . implode(', ', array_values($missing)));
        }

        // CT-F07-03 : photos F09 complètes (toutes les vues minimum requises)
        $missingViews = $this->missingPhotoViews($delivery);
        if (!empty($missingViews)) {
            throw new RuntimeException('CT-F07-03 : vues photographiques F09 incomplètes : ' . implode(', ', array_values($missingViews)));
        }

        // CT-F07-04 : réserve obligatoire si écart conformité
        $report = $delivery->conformity_variances ?? [];
        $hasVariance = ($report['has_blocker'] ?? false) || ($report['has_major'] ?? false) || ($report['has_minor'] ?? false);
        if ($hasVariance && $delivery->reserves()->where('status', 'open')->count() === 0) {
            throw new RuntimeException('CT-F07-04 : des écarts ont été détectés, au moins une réserve doit être ouverte et décrite.');
        }

        // CT-F07-05 : chaque dommage doit avoir au moins 1 photo
        $damagesWithoutPhoto = $delivery->damages()
            ->get()
            ->filter(fn ($d) => empty($d->photo_paths) || count((array) $d->photo_paths) === 0);
        if ($damagesWithoutPhoto->isNotEmpty()) {
            throw new RuntimeException('CT-F07-05 : des dommages sont enregistrés sans photo ; joignez au moins une image par dommage.');
        }

        return DB::transaction(function () use ($delivery, $programLine, $nature) {
            // 1. Création du Vehicle
            $orderLine = $programLine ? \App\Domain\Incorporation\Models\OrderLine::where('program_line_id', $programLine->id)->first() : null;
            $gridModel = ($orderLine && $orderLine->model_code)
                ? \App\Domain\VehicleGrid\Models\GridModel::where('code', $orderLine->model_code)->first()
                : null;

            $vehicle = new Vehicle();
            $vehicle->chassis_number = $delivery->chassis_number;
            $vehicle->chassis_readable = (bool) ($delivery->chassis_readable ?? true);
            $vehicle->brand = $gridModel?->brand_name ?: ($orderLine?->brand_name ?: 'N/A');
            $vehicle->model = $gridModel?->model_name ?: ($orderLine?->model_name ?: ($programLine?->budgeted_model_label ?: 'N/A'));
            $vehicle->color = $delivery->color_received ?: 'N/A';
            $vehicle->fuel_type = in_array($delivery->energy_type, ['Essence','Gasoil','Hybride','Electrique'], true)
                ? $delivery->energy_type : 'Essence';
            $vehicle->seats_count = $delivery->seats_count ?: ($nature === 'Moto' ? 2 : 5);
            $vehicle->mileage = (int) ($delivery->delivery_mileage ?? 0);
            $vehicle->is_insured = false;
            $vehicle->collected_by = Auth::id();
            // commissioning_date NOT NULL dans la table vehicles (compat F02)
            // => fallback sur delivery_date si pas encore immatriculé
            $vehicle->commissioning_date = $delivery->vehicle_registration_date ?: $delivery->delivery_date;
            $vehicle->technical_inspection_date = $delivery->technical_inspection_date;
            $vehicle->vehicle_type = $nature === 'Moto' ? 'Moto' : 'Auto';
            $vehicle->category = $programLine?->category_code ?: ($nature === 'Moto' ? 'Moto' : 'Berline');
            // contract_type vehicles enum : 'Sous contrat' | 'Flotte'
            $plContract = $programLine?->contract_type;
            $vehicle->contract_type = in_array($plContract, ['Sous contrat', 'Flotte'], true)
                ? $plContract
                : ($plContract === 'Contrat' ? 'Sous contrat' : 'Flotte');
            // vehicles.code_equipement est un code court (VARCHAR 4) distinct de l'equipment_code F01
            // on ne le propage pas depuis program_lines pour éviter la troncature
            $vehicle->code_equipement = null;
            $vehicle->code_immo_dbcg = $programLine?->dbcg_immo_code
                ? substr($programLine->dbcg_immo_code, 0, 13)
                : null;
            $vehicle->form_status = 'synchronized';
            $vehicle->data_origin = 'phase2_reception';
            // RG-F07-06 : véhicule devient « Disponible » au sens CDC Phase 2 (current_status).
            // Le status legacy (enum F02 lifecycle) reste « En reparation » tant que la
            // mise en service définitive (F13) n'a pas eu lieu.
            $vehicle->status = 'En reparation';
            $vehicle->program_line_id = $programLine?->id;
            $vehicle->current_status = VehicleStatusTransitionService::STATUS_AVAILABLE;
            $vehicle->current_tags = json_encode(['received']);
            $vehicle->delivery_date = $delivery->delivery_date;
            $vehicle->save();

            // 2. Lien delivery ↔ vehicle
            $delivery->vehicle_id = $vehicle->id;
            $delivery->status = 'validated';
            $delivery->validated_by = Auth::id();
            $delivery->validated_at = now();
            $delivery->save();

            // 3. ProgramLine passe en delivered + tag received
            if ($programLine) {
                $programLine->status = 'delivered';
                $programLine->save();
            }

            // Notification CDC — Véhicule réceptionné
            $this->notifyReceived($delivery->fresh());

            return $delivery->fresh();
        });
    }

    /**
     * Ajoute une réserve. Notifie DLA/DFC/DBCG + Val DLA.
     */
    public function addReserve(Delivery $delivery, array $data): DeliveryReserve
    {
        $reserve = DeliveryReserve::create(array_merge($data, [
            'delivery_id' => $delivery->id,
            'status' => 'open',
            'created_by' => Auth::id(),
        ]));
        $this->notifyReserve($delivery, $reserve);
        return $reserve;
    }

    public function liftReserve(DeliveryReserve $reserve, array $data): DeliveryReserve
    {
        if ($reserve->status === 'lifted') {
            throw new RuntimeException('Cette réserve est déjà levée.');
        }
        $reserve->fill([
            'status' => 'lifted',
            'lifted_at' => now()->toDateString(),
            'lifted_by' => Auth::id(),
            'resolution_notes' => $data['resolution_notes'] ?? null,
        ]);
        $reserve->save();
        return $reserve;
    }

    /**
     * Ajoute un dommage. Au moins 1 photo exigée à la saisie.
     */
    public function addDamage(Delivery $delivery, array $data): DeliveryDamage
    {
        if (empty($data['photo_paths']) || count((array) $data['photo_paths']) === 0) {
            throw new RuntimeException('CT-F07-05 : au moins une photo est obligatoire pour enregistrer un dommage.');
        }
        return DeliveryDamage::create(array_merge($data, [
            'delivery_id' => $delivery->id,
            'created_by' => Auth::id(),
        ]));
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * CT-F07-03 : check les vues de photos F09 présentes dans deliveries.photos.
     * @return array<string,string>
     */
    public function missingPhotoViews(Delivery $delivery): array
    {
        $photos = (array) ($delivery->photos ?? []);
        $missing = [];
        foreach (self::REQUIRED_PHOTO_VIEWS as $view => $label) {
            if (empty($photos[$view])) {
                $missing[$view] = $label;
            }
        }
        return $missing;
    }

    protected function assertChassisUnique(string $chassis, ?string $excludeDeliveryId = null): void
    {
        // Check sur vehicles (parc)
        if (Vehicle::where('chassis_number', $chassis)->exists()) {
            throw new RuntimeException('CT-F07-01 : un véhicule avec le numéro de châssis "' . $chassis . '" existe déjà dans le parc.');
        }
        // Check sur deliveries (hors soi-même)
        $q = Delivery::where('chassis_number', $chassis);
        if ($excludeDeliveryId) {
            $q->where('id', '!=', $excludeDeliveryId);
        }
        if ($q->exists()) {
            throw new RuntimeException('CT-F07-01 : une autre fiche réception utilise déjà le numéro de châssis "' . $chassis . '".');
        }
    }

    // ------------------------------------------------------------------
    // Notifications CDC
    // ------------------------------------------------------------------

    protected function notifyAvailable(Delivery $delivery): void
    {
        $this->writeNotif(
            ['agent_dla', 'validateur_dla', 'agent_dfc', 'agent_dbcg'],
            'delivery.available',
            'Véhicule disponible chez le concessionnaire',
            "Avis de disponibilité reçu pour la ligne {$delivery->programLine?->equipment_code}.",
            ['delivery_id' => $delivery->id, 'program_line_id' => $delivery->program_line_id]
        );
    }

    protected function notifyReceived(Delivery $delivery): void
    {
        $this->writeNotif(
            ['agent_dla', 'validateur_dla', 'agent_dfc', 'agent_dbcg'],
            'delivery.received',
            'Véhicule réceptionné',
            "Fiche réception validée (châssis {$delivery->chassis_number}) pour la ligne {$delivery->programLine?->equipment_code}.",
            ['delivery_id' => $delivery->id, 'vehicle_id' => $delivery->vehicle_id, 'program_line_id' => $delivery->program_line_id]
        );
    }

    protected function notifyReserve(Delivery $delivery, DeliveryReserve $reserve): void
    {
        $this->writeNotif(
            ['agent_dla', 'validateur_dla', 'agent_dfc', 'agent_dbcg'],
            'delivery.reserve_opened',
            'Réserve enregistrée à la réception',
            "Réserve [" . $reserve->severity . "] : " . mb_strimwidth($reserve->description, 0, 120, '…'),
            ['delivery_id' => $delivery->id, 'reserve_id' => $reserve->id, 'severity' => $reserve->severity]
        );
    }

    protected function writeNotif(array $roles, string $type, string $title, string $message, array $data): void
    {
        $userIds = User::role($roles)->pluck('id')->all();
        if (empty($userIds)) return;
        $now = now();
        $rows = [];
        foreach (array_unique($userIds) as $uid) {
            $rows[] = [
                'id' => (string) Str::uuid(),
                'user_id' => $uid,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => json_encode($data),
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('notifications')->insert($rows);
    }
}
