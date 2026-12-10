<?php

namespace App\Domain\Notification\Notifications\Phase2;

use App\Domain\Incorporation\Models\OutOfBudgetRequest;

class OutOfBudgetSubmitted extends Phase2Notification
{
    public function __construct(public readonly OutOfBudgetRequest $request)
    {
    }

    protected function title(): string
    {
        return "Demande hors budget {$this->request->request_number} soumise";
    }

    protected function body(): string
    {
        $amount = number_format(($this->request->unit_estimate ?? 0) * ($this->request->quantity ?? 1), 0, ',', ' ');
        return "Une demande hors budget de {$amount} FCFA ({$this->request->nature}, motif {$this->request->motif}) attend validation.";
    }

    protected function actionUrl(): ?string
    {
        return url("/f03/{$this->request->id}");
    }

    protected function payload(): array
    {
        return ['request_id' => $this->request->id, 'request_number' => $this->request->request_number];
    }
}
