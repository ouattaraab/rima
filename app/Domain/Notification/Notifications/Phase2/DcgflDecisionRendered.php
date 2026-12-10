<?php

namespace App\Domain\Notification\Notifications\Phase2;

use App\Domain\Incorporation\Models\OutOfBudgetRequest;

/**
 * Lot 6 F02 - RG-F02-06 : notification envoyee au DBCG lorsqu'une decision DCGFL
 * est rendue sur une demande de renouvellement anticipe (validation ou rejet).
 */
class DcgflDecisionRendered extends Phase2Notification
{
    public function __construct(
        public readonly OutOfBudgetRequest $request,
        public readonly string $decision, // 'validated' | 'rejected'
        public readonly ?string $motif = null,
    ) {
    }

    protected function title(): string
    {
        $label = $this->decision === 'validated' ? 'validee' : 'rejetee';
        return "Decision DCGFL {$label} : {$this->request->request_number}";
    }

    protected function body(): string
    {
        $label = $this->decision === 'validated' ? 'validee' : 'rejetee';
        $tail = $this->motif ? " Motif : {$this->motif}." : '';
        return "La demande de renouvellement anticipe {$this->request->request_number} a ete {$label} "
            . "par la DCGFL." . $tail;
    }

    protected function actionUrl(): ?string
    {
        return url("/f03/{$this->request->id}");
    }

    protected function payload(): array
    {
        return [
            'request_id'     => $this->request->id,
            'request_number' => $this->request->request_number,
            'decision'       => $this->decision,
            'motif'          => $this->motif,
        ];
    }
}
