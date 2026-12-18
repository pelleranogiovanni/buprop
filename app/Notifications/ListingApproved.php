<?php

namespace App\Notifications;

use App\Models\Listing;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso al publicador de que su publicación fue aprobada (HU-005 CA2).
 */
class ListingApproved extends Notification
{
    use Queueable;

    public function __construct(public readonly Listing $listing) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->listing->property->title;

        return (new MailMessage)
            ->subject('Tu publicación fue aprobada')
            ->greeting('¡Hola '.$notifiable->name.'!')
            ->line("Tu publicación \"{$title}\" fue aprobada y ya está visible para los interesados en BuProp.")
            ->action('Ver publicación', route('properties.show', $this->listing->listing_id))
            ->line('Podés seguir sus consultas y solicitudes de visita desde tu panel de publicaciones.');
    }
}
