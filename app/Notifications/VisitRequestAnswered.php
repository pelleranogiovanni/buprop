<?php

namespace App\Notifications;

use App\Models\VisitRequest;
use App\Support\VisitTerms;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso al interesado de que el publicador confirmó o rechazó su solicitud de visita.
 */
class VisitRequestAnswered extends Notification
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
        $confirmed = $this->visit->status === VisitRequest::STATUS_SCHEDULED;

        $mail = (new MailMessage)
            ->subject($confirmed ? "Tu visita a \"{$title}\" fue confirmada" : "Tu solicitud de visita a \"{$title}\" fue rechazada")
            ->greeting('Hola '.$notifiable->name.',');

        if ($confirmed) {
            $mail->line("El publicador confirmó tu visita a \"{$title}\" para el ".VisitTerms::when($this->visit).'.')
                ->line('Si necesitás coordinar algún detalle, te van a contactar por el medio que indicaste.');
        } else {
            $mail->line("El publicador no puede recibirte en la fecha que pediste para \"{$title}\".");
            if ($reason = $this->visit->comment['rejection_reason']) {
                $mail->line('Motivo: '.$reason);
            }
            $mail->line('Podés enviar una nueva solicitud con otra fecha.');
        }

        return $mail->action('Ver mis solicitudes', route('tenant.visits.index'));
    }
}
