<?php

namespace App\Domain\Incorporation\Models;

use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * F05 - Lettre de commande.
 */
class Order extends Model
{
    use HasUuids;

    protected $fillable = [
        'order_number',
        'dealer_id',
        'financing_mode',
        'current_version',
        'status',
        'sent_date',
        'ack_received_date',
        'expected_delivery_date',
        'delivery_terms',
        'total_amount_ht',
        'total_amount_ttc',
        'dcgfl_signed_at',
        'dcgfl_signed_by',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sent_date' => 'date',
            'ack_received_date' => 'date',
            'expected_delivery_date' => 'date',
            'dcgfl_signed_at' => 'date',
            'total_amount_ht' => 'decimal:2',
            'total_amount_ttc' => 'decimal:2',
        ];
    }

    public const STATUSES = ['draft', 'pending_dcgfl_signature', 'sent', 'ack_received', 'delivered', 'cancelled'];

    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(OrderVersion::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(OrderAttachment::class);
    }

    public function financing(): HasOne
    {
        return $this->hasOne(Financing::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function dcgflSigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dcgfl_signed_by');
    }

    public function currentVersion(): ?OrderVersion
    {
        return $this->versions()->where('version_number', $this->current_version)->first();
    }

    /**
     * MVP1 : pas de table dealers; on tente de résoudre le nom via le sourcing
     * retenu de la première ligne. Fallback sur un identifiant lisible.
     */
    public function getDealerNameAttribute(): string
    {
        $firstLine = $this->lines()->with('programLine.sourcing.retainedOffer')->first();
        $offer = $firstLine?->programLine?->sourcing?->retainedOffer;
        $name = $offer?->options_json['dealer_name'] ?? null;

        if ($name) {
            return $name;
        }

        return $this->dealer_id ? 'Concessionnaire ' . substr($this->dealer_id, 0, 8) : '—';
    }
}
