<?php

namespace App\Domain\Incorporation\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutOfBudgetAttachment extends Model
{
    use HasUuids;

    protected $fillable = [
        'request_id',
        'type',
        'file_path',
        'original_name',
        'size_bytes',
        'uploaded_by',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
        ];
    }

    /**
     * RG-F03-02 / CT-F03-01 : liste controlee des types de pieces jointes CDC.
     * Cle technique (snake_case stocke en BDD) => libelle humain FR.
     */
    public const ATTACHMENT_TYPES = [
        'demande_formelle'       => 'Demande formelle signée directeur',
        'fiche_instruction_dbcg' => "Fiche d'instruction DBCG (avis + disponibilité budgétaire)",
        'constat_sinistre'       => 'Constat de sinistre',
        'declaration_sinistre'   => 'Déclaration de sinistre',
        'expertise_sinistre'     => 'Expertise du sinistre',
        'position_assureur'      => "Position de l'assureur",
        'rapport_technique'      => 'Rapport technique DLA ou garage',
        'acte_nomination'        => 'Note ou acte de nomination',
        'note_cadrage'           => 'Note de cadrage ou décision de lancement',
        'autre'                  => 'Autre',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(OutOfBudgetRequest::class, 'request_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
