<?php

namespace App\Domain\Incorporation\Models;

use App\Domain\Referential\Models\Bank;
use App\Domain\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * F06 - Financement d'une commande (fonds propres via J@DE OU credit-bail).
 */
class Financing extends Model
{
    use HasUuids;

    protected $fillable = [
        'order_id',
        'mode',
        'approval_status',
        'approved_at',
        'approved_by',
        'rejection_reason',
        'jade_order_reference',
        'pro_forma_invoice_path',
        'dossier_transmitted_at',
        'dossier_transmitted_by',
        'bank_id',
        'bank_mail_sent_date',
        'contract_received_date',
        'contract_signed_sodeci_date',
        'contract_signed_bank_date',
        'contract_path',
        'contract_number',
        'financing_bond_number',
        'financing_bond_date',
        'financing_duration_months',
        'withdrawal_start_date',
        'withdrawal_amount',
        'tag',
        'derogation_motif',
        'derogation_validated_by',
        'derogation_validated_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'date',
            'dossier_transmitted_at' => 'date',
            'bank_mail_sent_date' => 'date',
            'contract_received_date' => 'date',
            'contract_signed_sodeci_date' => 'date',
            'contract_signed_bank_date' => 'date',
            'financing_bond_date' => 'date',
            'withdrawal_start_date' => 'date',
            'derogation_validated_at' => 'datetime',
            'withdrawal_amount' => 'decimal:2',
        ];
    }

    public const APPROVAL_STATUSES = ['pending_validator_dfc', 'approved', 'rejected'];

    public const MODES = ['credit_bail', 'funds_own'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function theoreticalEndDate(): ?\Carbon\CarbonImmutable
    {
        if (!$this->withdrawal_start_date || !$this->financing_duration_months) {
            return null;
        }
        return \Carbon\CarbonImmutable::parse($this->withdrawal_start_date)
            ->addMonths((int) $this->financing_duration_months);
    }
}
