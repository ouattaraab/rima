<?php

namespace App\Domain\Notification\Notifications\Phase2;

use App\Domain\Incorporation\Models\OutOfBudgetRequest;

class OutOfBudgetRejected extends Phase2Notification
{
    public function __construct(public readonly OutOfBudgetRequest $request, public readonly ?string $motif = null)
    {
    }

    protected function title(): string
    {
        return "Demande hors budget {$this->request->request_number} rejetée";
    }

    protected function body(): string
    {
        $motif = $this->motif ?? $this->request->dbcg_decision_motif ?? 'Non précisé';
        return "Votre demande hors budget {$this->request->request_number} a été rejetée. Motif : {$motif}";
    }

    protected function actionUrl(): ?string
    {
        return url("/f03/{$this->request->id}");
    }

    protected function payload(): array
    {
        return ['request_id' => $this->request->id, 'motif' => $this->motif];
    }
}
