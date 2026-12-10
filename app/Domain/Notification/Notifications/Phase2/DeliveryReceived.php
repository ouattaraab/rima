<?php

namespace App\Domain\Notification\Notifications\Phase2;

use App\Domain\Incorporation\Models\Delivery;

class DeliveryReceived extends Phase2Notification
{
    public function __construct(public readonly Delivery $delivery)
    {
    }

    protected function title(): string
    {
        return 'Réception véhicule validée';
    }

    protected function body(): string
    {
        $date = optional($this->delivery->delivery_date)->format('d/m/Y') ?? 'aujourd\'hui';
        return "Une réception a été validée le {$date} (BL n° {$this->delivery->delivery_bl_number}).";
    }

    protected function actionUrl(): ?string
    {
        return url("/f07/{$this->delivery->id}");
    }

    protected function payload(): array
    {
        return ['delivery_id' => $this->delivery->id, 'vehicle_id' => $this->delivery->vehicle_id];
    }
}
