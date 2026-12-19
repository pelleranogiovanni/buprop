<?php

namespace App\Notifications;

use App\Models\ContactRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso al propietario o inmobiliaria de una consulta nueva (HU-011 CA1).
 */
class ContactRequestReceived extends Notification
{
    use Queueable;

    public function __construct(public readonly ContactRequest $contact) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $requester = $this->contact->requester;
        $title = $this->contact->listing->property->title;
        $preference = ['email' => 'Email', 'phone' => 'Teléfono', 'whatsapp' => 'WhatsApp'][$this->contact->contact_preference]
            ?? $this->contact->contact_preference;

        $mail = (new MailMessage)
            ->subject("Nueva consulta sobre \"{$title}\"")
            ->greeting('Hola '.$notifiable->name.',')
            ->line("{$requester->name} envió una consulta sobre tu publicación \"{$title}\":")
            ->line('"'.$this->contact->message.'"')
            ->line("Prefiere que lo contactes por: {$preference}.")
            ->line("Email: {$requester->email}");

        if ($phone = $this->contact->contact_phone ?: $requester->phone) {
            $mail->line("Teléfono: {$phone}");
        }

        return $mail->action('Ver consulta', route('publisher.contacts.index'));
    }
}
