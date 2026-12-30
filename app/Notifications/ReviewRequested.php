<?php

namespace App\Notifications;

use App\Models\DocumentReview;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReviewRequested extends Notification implements ShouldQueue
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

        return (new MailMessage)
            ->subject("Documento por revisar: $title")
            ->line("{$this->review->user->name} envió «{$title}» a revisión.")
            ->action('Revisar el documento', route('reviews.show', $this->review));
    }
}
