<?php

namespace App\Domain\Notification\Notifications\Phase2;

use App\Domain\Incorporation\Models\OutOfBudgetRequest;

class OutOfBudgetValidated extends Phase2Notification
{
    public function __construct(public readonly OutOfBudgetRequest $request)
    {
    }

    protected function title(): string
    {
        return "Demande hors budget {$this->request->request_number} validée";
    }

    protected function body(): string
    {
        return "Votre demande hors budget {$this->request->request_number} a été validée. Une ligne de programme sera créée.";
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
