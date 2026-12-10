<?php

namespace App\Domain\Notification\Notifications\Phase2;

use App\Domain\Incorporation\Models\Financing;

class FinancingEndingSoon extends Phase2Notification
{
    public function __construct(
        public readonly Financing $financing,
        public readonly int $daysRemaining
    ) {
    }

    protected function title(): string
    {
        return 'Fin théorique de financement proche';
    }

    protected function body(): string
    {
        $contract = $this->financing->contract_number ?? $this->financing->id;
        return "Le financement (contrat {$contract}) arrive à son échéance théorique dans {$this->daysRemaining} jour(s).";
    }

    protected function actionUrl(): ?string
    {
        return url("/f06/{$this->financing->id}");
    }

    protected function payload(): array
    {
        return [
            'financing_id' => $this->financing->id,
            'order_id' => $this->financing->order_id,
            'days_remaining' => $this->daysRemaining,
        ];
    }
}
