<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\Program;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Incorporation\Models\ProgramRevision;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * F01 - Enregistre les revisions tracees post-validation (RG-F01-09).
 * Pas de workflow de validation : chaque revision s'applique immediatement
 * avec un motif obligatoire. L'observer d'audit F15 est automatiquement alimente
 * par les hooks Eloquent sur Program, ProgramLine et ProgramRevision.
 */
class ProgramRevisionService
{
    public function __construct(
        protected ProgramLineService $lineService,
    ) {
    }

    /**
     * Applique une revision :
     *   - si line_action vide : revision du cartouche programme
     *   - sinon : creation / mise a jour / suppression d'une ligne
     * Enregistre une entree dans program_revisions.
     */
    public function apply(Program $program, array $data): ProgramRevision
    {
        return DB::transaction(function () use ($program, $data) {
            $target = 'program';
            $lineId = null;
            $before = [];
            $after = [];
            $changesApplied = false;

            $lineAction = $data['line_action'] ?? null;

            if (!$lineAction) {
                // Revision du cartouche
                $before = $program->only([
                    'budget_reference',
                    'dg_decision_reference',
                    'dg_decision_date',
                    'budget_validation_date',
                    'notified_amount',
                ]);

                $update = array_filter([
                    'budget_reference' => $data['budget_reference'] ?? null,
                    'dg_decision_reference' => $data['dg_decision_reference'] ?? null,
                    'dg_decision_date' => $data['dg_decision_date'] ?? null,
                    'budget_validation_date' => $data['budget_validation_date'] ?? null,
                    'notified_amount' => $data['notified_amount'] ?? null,
                ], fn ($v) => $v !== null && $v !== '');

                if (!empty($update)) {
                    $program->update($update);
                    // wasChanged() renvoie true uniquement si une colonne a vraiment ete modifiee en BDD.
                    // Les champs pre-remplis avec une valeur identique a l'actuel ne declenchent rien.
                    $changesApplied = $program->wasChanged(array_keys($update));
                }
                $after = array_intersect_key($program->fresh()->toArray(), $before);
            } else {
                $lineData = $this->extractLineData($data);

                if ($lineAction === 'create') {
                    $target = 'line_create';
                    $line = $this->lineService->create($program, $lineData, 'planned');
                    $lineId = $line->id;
                    $after = $line->fresh()->toArray();
                    $changesApplied = true;
                } elseif ($lineAction === 'update') {
                    $line = ProgramLine::where('program_id', $program->id)
                        ->where('id', $data['line_id'])
                        ->firstOrFail();
                    $target = 'line_update';
                    $before = $line->toArray();
                    $line = $this->lineService->update($line, $lineData);
                    $after = $line->toArray();
                    $lineId = $line->id;
                    $changesApplied = true;
                } elseif ($lineAction === 'delete') {
                    $line = ProgramLine::where('program_id', $program->id)
                        ->where('id', $data['line_id'])
                        ->firstOrFail();
                    $target = 'line_delete';
                    $before = $line->toArray();
                    $lineId = $line->id;
                    $this->lineService->delete($line);
                    $changesApplied = true;
                }
            }

            $revision = ProgramRevision::create([
                'program_id' => $program->id,
                'program_line_id' => $lineId,
                'target' => $target,
                'motif' => $data['motif'],
                'before_data' => $before ?: null,
                'after_data' => $after ?: null,
                'created_by' => Auth::id(),
                'created_at' => now(),
            ]);

            // Compteur sur le programme (hors timestamps pour ne pas re-updater)
            $program->forceFill([
                'revisions_count' => $program->revisions_count + 1,
                'last_revised_at' => now(),
            ])->save();

            // Attribut non persiste pour que le controller distingue
            // "revision enregistree avec changements" de "revision enregistree a vide".
            $revision->setAttribute('changes_applied', $changesApplied);

            return $revision;
        });
    }

    /**
     * Extrait les champs "line_*" en champs "line" normaux attendus par ProgramLineService.
     */
    protected function extractLineData(array $data): array
    {
        return array_filter([
            'nature' => $data['line_nature'] ?? null,
            'contract_type' => $data['line_contract_type'] ?? null,
            'category_code' => $data['line_category_code'] ?? null,
            'need_type' => $data['line_need_type'] ?? null,
            'equipment_code' => $data['line_equipment_code'] ?? null,
            'structure_code' => $data['line_structure_code'] ?? null,
            'beneficiary_matricule' => $data['line_beneficiary_matricule'] ?? null,
            'beneficiary_pool' => $data['line_beneficiary_pool'] ?? null,
            'desired_delivery_date' => $data['line_desired_delivery_date'] ?? null,
            'quarter' => $data['line_quarter'] ?? null,
            'unit_budget' => $data['line_unit_budget'] ?? null,
            'budgeted_model_code' => $data['line_budgeted_model_code'] ?? null,
            'replaced_vehicle_chassis' => $data['line_replaced_vehicle_chassis'] ?? null,
            'prevision_financing' => $data['line_prevision_financing'] ?? null,
            'observations' => $data['line_observations'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
    }
}
