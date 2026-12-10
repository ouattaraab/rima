<?php

namespace App\Domain\Notification\Notifications\Phase2;

use App\Domain\Incorporation\Models\Order;

class OrderSent extends Phase2Notification
{
    public function __construct(public readonly Order $order)
    {
    }

    protected function title(): string
    {
        return "Lettre de commande {$this->order->order_number} envoyée";
    }

    protected function body(): string
    {
        $ttc = number_format((float) ($this->order->total_amount_ttc ?? 0), 0, ',', ' ');
        return "La lettre de commande {$this->order->order_number} ({$ttc} FCFA TTC, financement {$this->order->financing_mode}) a été envoyée.";
    }

    protected function actionUrl(): ?string
    {
        return url("/f05/{$this->order->id}");
    }

    protected function payload(): array
    {
        return ['order_id' => $this->order->id, 'order_number' => $this->order->order_number];
    }
}
