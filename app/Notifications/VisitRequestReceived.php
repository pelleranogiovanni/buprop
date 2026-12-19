<?php

namespace App\Notifications;

use App\Models\VisitRequest;
use App\Support\VisitTerms;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso al propietario o inmobiliaria de una solicitud de visita (HU-012 CA1 y CA2).
 */
class VisitRequestReceived extends Notification
{
    use Queueable;

    public function __construct(public readonly VisitRequest $visit) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->visit->listing->property->title;

        $mail = (new MailMessage)
            ->subject("Nueva solicitud de visita para \"{$title}\"")
            ->greeting('Hola '.$notifiable->name.',')
            ->line("{$this->visit->requester->name} quiere visitar tu propiedad \"{$title}\".")
            ->line('Fecha preferida: '.VisitTerms::when($this->visit));

        if ($this->visit->alternative_date) {
            $mail->line('Fecha alternativa: '.$this->visit->alternative_date->format('d/m/Y'));
        }
        if ($comment = $this->visit->comment['text']) {
            $mail->line('Comentario: "'.$comment.'"');
        }

        return $mail
            ->line('La visita no queda confirmada automáticamente: confirmala o rechazala desde tu panel.')
            ->action('Ver solicitud', route('publisher.visits.index'));
    }
}
