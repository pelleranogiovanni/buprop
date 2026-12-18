<?php

namespace App\Notifications;

use App\Models\Listing;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Aviso al publicador de que su publicación fue rechazada, con el motivo (HU-005 CA3).
 */
class ListingRejected extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Listing $listing,
        public readonly string $reason,
    ) {}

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
            ->subject('Tu publicación fue rechazada')
            ->greeting('Hola '.$notifiable->name.',')
            ->line("Revisamos tu publicación \"{$title}\" y por ahora no puede mostrarse públicamente.")
            ->line('Motivo: '.$this->reason)
            ->action('Corregir publicación', route('listings.edit', $this->listing->listing_id))
            ->line('Cuando guardes los cambios, la publicación vuelve a revisión.');
    }
}
