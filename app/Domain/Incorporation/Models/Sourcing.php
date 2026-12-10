<?php

namespace App\Domain\Incorporation\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * F04 - Sourcing : choix du modele et concessionnaire pour une ligne de programme.
 */
class Sourcing extends Model
{
    use HasUuids;

    protected $fillable = [
        'program_line_id',
        'budgeted_model_code',
        'proposed_model_code',
        'change_motif',
        'change_motif_code',
        'dealer_id',
        'retained_price',
        'validated_quantity',
        'budgetary_price_variance',
        'announced_delivery_date',
        'target_delivery_variance_days',
        'warranty_duration',
        'warranty_km',
        'options_json',
        'comparison_notes',
        'status',
        'validated_by',
        'validated_at',
        'validation_session_date',
        'validation_participants',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'retained_price' => 'decimal:2',
            'budgetary_price_variance' => 'decimal:2',
            'announced_delivery_date' => 'date',
            'validated_at' => 'datetime',
            'validation_session_date' => 'date',
            'options_json' => 'array',
            'validation_participants' => 'array',
        ];
    }

    public function programLine(): BelongsTo
    {
        return $this->belongsTo(ProgramLine::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(SourcingAttachment::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(SourcingOffer::class);
    }

    /**
     * Relation Eloquent (eager-loadable via with('retainedOffer')) :
     * l'unique offre marquée "retenue" pour ce sourcing.
     */
    public function retainedOffer(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SourcingOffer::class)->where('is_retained', true);
    }
}
