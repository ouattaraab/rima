<?php

namespace App\Domain\Incorporation\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * F01 - Programme budgetaire annuel d'incorporation.
 */
class Program extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'vehicle_programs';

    protected $fillable = [
        'exercise_year',
        'budget_reference',
        'dg_decision_reference',
        'dg_decision_date',
        'budget_validation_date',
        'consolidated_amount',
        'notified_amount',
        'status',
        'imported_by',
        'imported_at',
        'validated_by',
        'validated_at',
        'import_file_path',
        'anomaly_report',
        'revisions_count',
        'last_revised_at',
    ];

    protected function casts(): array
    {
        return [
            'dg_decision_date' => 'date',
            'budget_validation_date' => 'date',
            'imported_at' => 'datetime',
            'validated_at' => 'datetime',
            'last_revised_at' => 'datetime',
            'consolidated_amount' => 'decimal:2',
            'notified_amount' => 'decimal:2',
            'anomaly_report' => 'array',
        ];
    }

    public const STATUSES = ['draft', 'validated', 'locked'];

    public function lines(): HasMany
    {
        return $this->hasMany(ProgramLine::class, 'program_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ProgramRevision::class, 'program_id')->orderByDesc('created_at');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isValidated(): bool
    {
        return in_array($this->status, ['validated', 'locked'], true);
    }

    /**
     * Le programme est bloque (RG-F01-08) si au moins une ligne requires_dcgfl_validation
     * (CT-F01-08 : renouvellement anticipe) tant que cette validation n'est pas acquise.
     */
    public function hasPendingDcgflValidations(): bool
    {
        return $this->lines()
            ->where('requires_dcgfl_validation', true)
            ->whereNull('dcgfl_validation_date')
            ->exists();
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    /**
     * Enveloppe totale calculee a la volee (somme qte x PU sur les lignes actives).
     *
     * Priorite a la valeur pre-calculee par le controleur (addSelect enveloppe_total) ;
     * fallback sur une somme live si personne ne l'a injectee. Permet un acces
     * direct partout ailleurs via $program->enveloppe_total.
     */
    public function getEnveloppeTotalAttribute(): float
    {
        // Si le controleur a deja pousse la valeur via addSelect, on la rend.
        if (array_key_exists('enveloppe_total', $this->attributes)) {
            return (float) $this->attributes['enveloppe_total'];
        }

        return (float) $this->lines()
            ->sum(DB::raw('COALESCE(quantity,1) * COALESCE(unit_budget,0)'));
    }
}
