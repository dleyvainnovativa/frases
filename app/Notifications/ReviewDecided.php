<?php

namespace App\Notifications;

use App\Enums\ReviewStatus;
use App\Models\DocumentReview;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReviewDecided extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private DocumentReview $review) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->review->version->snapshot['title'];
        $url = route('publication.edit', $this->review->document_id);

        if ($this->review->status === ReviewStatus::Approved) {
            return (new MailMessage)
                ->subject("Se publicó «{$title}»")
                ->line("La revisión terminó y «{$title}» ya está publicado.")
                ->action('Ver la publicación', $url);
        }

        return (new MailMessage)
            ->subject("Cambios solicitados en «{$title}»")
            ->line("Quien revisó «{$title}» pide cambios antes de publicarlo:")
            ->line($this->review->comment)
            ->action('Abrir el documento', $url);
    }
}
