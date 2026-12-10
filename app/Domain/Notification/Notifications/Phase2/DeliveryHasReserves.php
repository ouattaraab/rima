<?php

namespace App\Domain\Notification\Notifications\Phase2;

use App\Domain\Incorporation\Models\DeliveryReserve;

class DeliveryHasReserves extends Phase2Notification
{
    public function __construct(public readonly DeliveryReserve $reserve)
    {
    }

    protected function title(): string
    {
        return 'Réserve bloquante émise sur une réception';
    }

    protected function body(): string
    {
        return "Une réserve bloquante a été émise à la réception : « {$this->reserve->description} » (sévérité : {$this->reserve->severity}).";
    }

    protected function actionUrl(): ?string
    {
        return url("/f07/{$this->reserve->delivery_id}");
    }

    protected function payload(): array
    {
        return ['reserve_id' => $this->reserve->id, 'severity' => $this->reserve->severity];
    }
}
