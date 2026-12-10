<?php

namespace App\Domain\Incorporation\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F04 - Offre comparative d'un sourcing.
 * Table : sourcing_offers (migration 110002).
 * Une seule offre marquee is_retained par sourcing.
 */
class SourcingOffer extends Model
{
    use HasUuids;

    protected $fillable = [
        'sourcing_id',
        'dealer_id',
        'model_code',
        'price_ht',
        'price_ttc',
        'delivery_lead_weeks',
        'warranty_duration_months',
        'warranty_km',
        'options_json',
        'technical_specs_json',
        'offer_path',
        'pro_forma_path',
        'technical_sheet_path',
        'is_retained',
        'comments',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'price_ht' => 'decimal:2',
            'price_ttc' => 'decimal:2',
            'is_retained' => 'boolean',
            'options_json' => 'array',
            'technical_specs_json' => 'array',
        ];
    }

    public function sourcing(): BelongsTo
    {
        return $this->belongsTo(Sourcing::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Nom concessionnaire stocke dans options_json.dealer_name (champ libre MVP1).
     * Une table referentiel dealers viendra en MVP2+.
     */
    public function getDealerNameAttribute(): ?string
    {
        return $this->options_json['dealer_name'] ?? null;
    }

    /**
     * Au moins une PJ : fiche technique + (offre OU pro forma) — RG-F04-03.
     */
    public function hasAttachment(): bool
    {
        return (bool) ($this->offer_path || $this->pro_forma_path || $this->technical_sheet_path);
    }
}
