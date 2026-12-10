<?php

namespace App\Domain\Notification\Notifications\Phase2;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Classe de base pour les notifications PRIMA Phase 2.
 * Canaux : mail + database, asynchrone via queue.
 */
abstract class Phase2Notification extends Notification implements ShouldQueue
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => static::class,
            'title' => $this->title(),
            'body' => $this->body(),
            'url' => $this->actionUrl(),
            'payload' => $this->payload(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage())
            ->subject('[PRIMA] ' . $this->title())
            ->line($this->body());

        if ($url = $this->actionUrl()) {
            $mail->action('Ouvrir dans PRIMA', $url);
        }

        return $mail;
    }

    abstract protected function title(): string;
    abstract protected function body(): string;

    protected function actionUrl(): ?string
    {
        return null;
    }

    protected function payload(): array
    {
        return [];
    }
}
