<?php

namespace App\Domain\Incorporation\Services;

use App\Domain\Incorporation\Models\Program;
use App\Domain\Incorporation\Models\ProgramLine;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * F01 - Service partage de creation / mise a jour d'une ligne de programme.
 * Utilise par la gestion normale (brouillon) et par la revision tracee post-validation.
 */
class ProgramLineService
{
    public function __construct(
        protected EquipmentCodeGenerator $codeGenerator,
    ) {
    }

    /**
     * Cree une ligne a partir d'un tableau brut (champs valides par FormRequest).
     * $statusOverride permet de forcer "planned" lors d'une revision post-validation.
     */
    public function create(Program $program, array $data, ?string $statusOverride = null): ProgramLine
    {
        return DB::transaction(function () use ($program, $data, $statusOverride) {
            $resolved = $this->resolveLineData($data);

            return ProgramLine::create(array_merge($resolved, [
                'program_id' => $program->id,
                'origin' => 'budget',
                'status' => $statusOverride ?? ($program->isDraft() ? 'draft' : 'planned'),
                'created_by' => Auth::id(),
            ]));
        });
    }

    /**
     * Met a jour les champs d'une ligne.
     */
    public function update(ProgramLine $line, array $data): ProgramLine
    {
        return DB::transaction(function () use ($line, $data) {
            $resolved = $this->resolveLineData($data, keepExistingCode: $line->equipment_code);
            $line->fill($resolved);
            $line->save();
            return $line->fresh();
        });
    }

    /**
     * Soft-delete une ligne.
     */
    public function delete(ProgramLine $line): void
    {
        $line->delete();
    }

    protected function resolveLineData(array $data, ?string $keepExistingCode = null): array
    {
        $provisional = empty($data['equipment_code']);
        $equipmentCode = $data['equipment_code'] ?? $keepExistingCode;

        if (!$equipmentCode && !empty($data['structure_code'])) {
            try {
                $equipmentCode = $this->codeGenerator->generate(
                    substr($data['structure_code'], 0, 4),
                    true
                );
            } catch (\Throwable $e) {
                $equipmentCode = 'PROV-' . uniqid();
            }
        }

        $replacedVehicleId = null;
        if (!empty($data['replaced_vehicle_chassis'])) {
            $replacedVehicleId = Vehicle::where('chassis_number', $data['replaced_vehicle_chassis'])
                ->value('id');
        }

        $isRenewal = ($data['need_type'] ?? 'extension') === 'renouvellement';
        $tags = [];
        if ($isRenewal) {
            $tags[] = 'renouvellement_programme';
        }

        // CDC p.19 : beneficiaire = Matricule XOR Pool (exclusivite stricte RG-F01-11)
        $pool = (bool) ($data['beneficiary_pool'] ?? false);
        $matricule = trim((string) ($data['beneficiary_matricule'] ?? ''));
        if ($pool) {
            $matricule = null;
        } elseif ($matricule === '') {
            $matricule = null;
        }

        return [
            'nature' => $data['nature'] ?? 'Vehicule',
            'category_code' => $data['category_code'] ?? null,
            'need_type' => $isRenewal ? 'renouvellement' : 'extension',
            'contract_type' => $data['contract_type'] ?? null,
            'equipment_code' => $equipmentCode,
            'equipment_code_provisional' => $provisional,
            'dbcg_immo_code' => $data['dbcg_immo_code'] ?? null,
            'beneficiary_matricule' => $matricule,
            'beneficiary_pool' => $pool,
            'structure_code' => $data['structure_code'] ?? null,
            'ci' => $data['ci'] ?? null,
            'desired_delivery_date' => $data['desired_delivery_date'] ?? null,
            'quarter' => (int) ($data['quarter'] ?? 1),
            'quantity' => 1,
            'unit_budget' => (float) ($data['unit_budget'] ?? 0),
            'budgeted_model_code' => $data['budgeted_model_code'] ?? null,
            'replaced_vehicle_id' => $replacedVehicleId,
            'prevision_financing' => $data['prevision_financing'] ?? null,
            'observations' => $data['observations'] ?? null,
            'anomaly_documented' => (bool) ($data['anomaly_documented'] ?? false),
            'anomaly_documentation_note' => $data['anomaly_documentation_note'] ?? null,
            'tags' => $tags,
        ];
    }
}
