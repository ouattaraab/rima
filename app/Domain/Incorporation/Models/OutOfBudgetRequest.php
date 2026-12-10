<?php

namespace App\Domain\Incorporation\Models;

use App\Domain\User\Models\User;
use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * F03 - Demande de vehicule hors budget.
 */
class OutOfBudgetRequest extends Model
{
    use HasUuids;

    protected $fillable = [
        'request_number',
        'need_type',
        'motif',
        'detailed_justification',
        'requesting_direction',
        'beneficiary_matricule',
        'beneficiary_pool',
        'nature',
        'category_code',
        'quantity',
        'unit_estimate',
        'desired_delivery_date',
        'replaced_vehicle_id',
        'dbcg_availability_notes',
        'state',
        'submission_date',
        'dbcg_decision_date',
        'dbcg_decision_by',
        'dbcg_decision_motif',
        'dcgfl_decision_date',
        'dcgfl_decision_by',
        'dcgfl_decision_motif',
        'reexamination_date',
        'complement_requested_by_role',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'beneficiary_pool' => 'boolean',
            'unit_estimate' => 'decimal:2',
            'desired_delivery_date' => 'date',
            'submission_date' => 'datetime',
            'dbcg_decision_date' => 'datetime',
            'dcgfl_decision_date' => 'datetime',
            'reexamination_date' => 'date',
        ];
    }

    public const STATES = [
        'draft',
        'submitted',
        'validated',
        'complement_requested',
        'reported',
        'rejected',
    ];

    /**
     * RG-F03-02 : liste controlee des motifs CDC.
     * Cle technique (snake_case stocke en BDD) => libelle humain FR.
     */
    public const MOTIFS = [
        'sinistre'               => 'Sinistre',
        'defaillance_technique'  => 'Défaillance technique',
        'situation_particuliere' => 'Situation particulière',
        'nomination'             => 'Nomination',
        'projet'                 => 'Projet',
        'besoin_operationnel'    => 'Besoin opérationnel nouveau',
    ];

    /**
     * RG-F03-02 : liste controlee des natures CDC.
     * Correspond au champ `need_type` en BDD.
     */
    public const NATURES = [
        'renouvellement_anticipe'  => 'Renouvellement anticipé',
        'extension_non_budgetisee' => 'Extension non budgétisée',
    ];

    /**
     * RG-F03-03 / CT-F03-01 : pieces obligatoires selon nature + motif.
     * Retourne la liste des types d'attachement requis a la soumission.
     *
     * @return array<int, string> Cles de OutOfBudgetAttachment::ATTACHMENT_TYPES
     */
    public static function requiredAttachmentTypes(string $nature, string $motif): array
    {
        // Pieces communes a toutes les demandes.
        $required = ['demande_formelle', 'fiche_instruction_dbcg'];

        if ($nature === 'renouvellement_anticipe') {
            if ($motif === 'sinistre') {
                $required = array_merge($required, [
                    'constat_sinistre',
                    'declaration_sinistre',
                    'expertise_sinistre',
                ]);
            } elseif ($motif === 'defaillance_technique') {
                $required[] = 'rapport_technique';
            }
        } elseif ($nature === 'extension_non_budgetisee') {
            if ($motif === 'nomination') {
                $required[] = 'acte_nomination';
            } elseif (in_array($motif, ['projet', 'besoin_operationnel'], true)) {
                $required[] = 'note_cadrage';
            }
        }

        return array_values(array_unique($required));
    }

    public function replacedVehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'replaced_vehicle_id');
    }

    public function dbcgDecider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dbcg_decision_by');
    }

    public function dcgflDecider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dcgfl_decision_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(OutOfBudgetAttachment::class, 'request_id');
    }

    public function programLines(): HasMany
    {
        return $this->hasMany(ProgramLine::class, 'out_of_budget_request_id');
    }
}
